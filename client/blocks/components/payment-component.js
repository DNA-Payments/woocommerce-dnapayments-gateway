import { useEffect, useRef, useState, useMemo, useCallback } from '@wordpress/element'
import { __ } from '@wordpress/i18n'

import errors from '../../common/errors'
import { logError } from '../../common/log'
import { tryParse } from '../../common/try-parse'
import { completePayment, getOrderIdFromPaymentData } from '../../common/complete-payment'
import { debounce } from '../../common/debounce'
import { addGatewayId, setNonces } from '../../common/utils'
import { GATEWAY_ID_APPLE_PAY } from '../../common/constants'
import { getPaymentComponentErrorMessage, isInitFailed, getWalletFundingConfig } from '../../common/payment-component-helper'
import { getValidationEvents, traceGate } from '../../common/validators'

import { triggerPlaceOrderButtonClick, useTogglePlaceOrderButtonDisabled } from '../utils/place-order-button'
import { dnaPaymentsSettingsData } from '../utils/get-settings'
import { getPaymentData } from '../utils/get-payment-data'
import { useCheckoutValidation } from '../hooks/use-checkout-validation'

import { ErrorMessage } from './error-message'

export const PaymentComponent = ({ containerId, componentInstance, gatewayId, errorMessage, props }) => {
    const {
        activePaymentMethod,
        emitResponse: { responseTypes, noticeContexts },
        components: { LoadingMask },
        eventRegistration: {
            onCheckoutSuccess,
            onCheckoutFail,
            onCheckoutValidation,
            onShippingRateSuccess,
            onShippingRateSelectSuccess,
        },
    } = props

    const [loadingState, setLoadingState] = useState('idle')
    const [errorMessages, setErrors] = useState([])

    // pay button container
    const containerRef = useRef(null)
    // full payment data
    const paymentDataRef = useRef()
    const orderKeyRef = useRef('')
    // preliminary payment data
    const draftPaymentDataRef = useRef()
    // resolve and reject of onBeforeProcessPayment
    const processPromiseRef = useRef()
    // resolve and reject of onCheckoutSuccess
    const checkoutPromiseRef = useRef()

    const { isTestMode, terminalId, paymentMethodsSettings } = dnaPaymentsSettingsData

    const paymentDataJSON = useMemo(() => {
        try {
            return JSON.stringify(getPaymentData(props))
        } catch (err) {
            logError(err)
            return '{}'
        }
    }, [props])

    const rejectCheckoutPromise = useCallback(
        (msg) => {
            if (checkoutPromiseRef.current?.status === 'pending') {
                checkoutPromiseRef.current.resolve({
                    type: responseTypes.ERROR,
                    message: msg || errors.CARD_PAYMENT_FAIL.message,
                    messageContext: noticeContexts.PAYMENTS,
                })
                checkoutPromiseRef.current.status = 'rejected'
            }
        },
        [responseTypes, noticeContexts],
    )

    const resolveCheckoutPromise = useCallback(
        (redirect) => {
            if (checkoutPromiseRef.current) {
                checkoutPromiseRef.current.resolve({
                    type: responseTypes.SUCCESS,
                    messageContext: noticeContexts.PAYMENTS,
                    redirectUrl: redirect,
                })
                checkoutPromiseRef.current.status = 'resolved'
            }
        },
        [responseTypes, noticeContexts],
    )

    const onMessages = useCallback((messages) => {
        if (messages.length) {
            processPromiseRef.current?.reject(messages[0])
        }
    }, [])
    useCheckoutValidation({ onCheckoutValidation, onMessages })

    const setupIntegration = useCallback(
        debounce(async () => {
            setErrors([])
            setLoadingState('loading')

            if (!containerRef.current) {
                return
            }

            containerRef.current.innerHTML = ''

            if (!componentInstance) {
                setLoadingState('failed')
                setErrors([errorMessage])
                return
            }

            componentInstance.isLoaded = false
            const fundingConfig = getWalletFundingConfig(paymentMethodsSettings, gatewayId)

            traceGate(
                fundingConfig
                    ? 'Wallet -> ' + gatewayId + '.init(): card acceptance rules applied'
                    : 'Wallet -> ' + gatewayId + '.init(): no acceptance rules sent, terminal configuration applies',
                fundingConfig || undefined
            )

            componentInstance.init({
                containerElement: containerRef.current,
                paymentData: draftPaymentDataRef.current,
                // Flat keys: the merchant-side contract the wallet components read. Omitted
                // entirely when there are no rules, so terminal configuration applies.
                ...(fundingConfig || {}),
                events: {
                    ...getValidationEvents('wallet'),
                    onClick: () => {
                        setErrors([])
                        setLoadingState('loading')
                        return { paymentData: draftPaymentDataRef.current }
                    },
                    onBeforeProcessPayment: () => {
                        return new Promise((resolve, reject) => {
                            processPromiseRef.current = { resolve, reject }
                            triggerPlaceOrderButtonClick()
                        })
                    },
                    onPaymentSuccess: async (paymentResult) => {
                        const redirect = paymentDataRef.current?.paymentSettings?.returnUrl
                        await completePayment({
                            paymentResult,
                            orderId: getOrderIdFromPaymentData(paymentDataRef.current),
                            orderKey: orderKeyRef.current,
                            redirect,
                            setLoading: (isLoading) => setLoadingState(isLoading ? 'loading' : 'done'),
                            setErrors,
                            page: 'checkout',
                        })
                        resolveCheckoutPromise(redirect)
                    },
                    onCancel: () => {
                        setLoadingState('done')
                        if (checkoutPromiseRef.current?.status === 'pending') {
                            rejectCheckoutPromise(errors.CARD_PAYMENT_CANCEL.message)
                        }
                    },
                    onError: (err) => {
                        const notShowError =
                            isInitFailed(err) && componentInstance.isLoaded && gatewayId === GATEWAY_ID_APPLE_PAY
                        const message = getPaymentComponentErrorMessage(err, errorMessage)
                        setLoadingState('failed')
                        if (!notShowError) {
                            setErrors(Array.isArray(message) ? message : [message])
                        }
                        if (checkoutPromiseRef.current?.status === 'pending') {
                            rejectCheckoutPromise(message)
                        }
                    },
                    onLoad: () => {
                        setLoadingState('done')
                        componentInstance.isLoaded = true
                    },
                },
                environment: isTestMode ? 'sandbox' : 'production',
                terminalId,
            })
        }),
        [componentInstance, errorMessage, gatewayId, rejectCheckoutPromise, resolveCheckoutPromise],
    )

    useEffect(() => {
        const handler = ({ processingResponse: { paymentDetails } }) =>
            new Promise((resolve, reject) => {
                checkoutPromiseRef.current = { resolve, reject, status: 'pending' }

                const paymentData = tryParse(paymentDetails.paymentData)
                const auth = tryParse(paymentDetails.auth)
                const nonces = tryParse(paymentDetails.nonces)
                orderKeyRef.current = paymentDetails.orderKey || ''

                setNonces(nonces)

                if (paymentData && auth) {
                    // Blocks compares postcodes without a space and ignoring case, so
                    // formatting-only edits may not trigger shipping updates. Normalize
                    // server postcodes like getAddress() to keep SDK initialization and
                    // payment processing consistent (e.g. "E1 5AN" and "E15AN").
                    const addresses = [
                        paymentData.customerDetails?.billingAddress,
                        paymentData.customerDetails?.deliveryDetails?.deliveryAddress,
                    ]

                    addresses.forEach((address) => {
                        if (address) {
                            address.postalCode = address.postalCode?.replace(' ', '').toUpperCase()
                        }
                    })

                    paymentData.merchantCustomData = addGatewayId(paymentData.merchantCustomData, gatewayId)
                    paymentDataRef.current = paymentData
                    processPromiseRef.current?.resolve({ paymentData, auth, token: auth.access_token })
                } else {
                    processPromiseRef.current?.reject(errors.CARD_PAYMENT_FAIL.message)
                    rejectCheckoutPromise()
                }
            })

        return onCheckoutSuccess(handler)
    }, [onCheckoutSuccess, rejectCheckoutPromise])

    useEffect(() => {
        const handler = async (params) => {
            const {
                processingResponse: {
                    message,
                    paymentDetails: { messages },
                },
            } = params

            const errorMessage = message || messages || errors.CARD_PAYMENT_FAIL.message
            processPromiseRef.current?.reject(errorMessage)

            if (checkoutPromiseRef.current?.status === 'pending') {
                return {
                    type: responseTypes.FAIL,
                    message: errorMessage,
                    messageContext: noticeContexts.CHECKOUT,
                }
            }
        }

        return onCheckoutFail(handler)
    }, [onCheckoutFail, responseTypes, noticeContexts])

    useEffect(() => {
        draftPaymentDataRef.current = JSON.parse(paymentDataJSON)
    }, [paymentDataJSON])

    useEffect(() => {
        // Refresh when available rates update (e.g. after an address change)
        // or a shipping selection finishes being saved.
        // Both events share setupIntegration's debounce timer, so calls within
        // the debounce window result in one initialization.
        const unsubscribeRates = onShippingRateSuccess(setupIntegration)
        const unsubscribeSelection = onShippingRateSelectSuccess(setupIntegration)

        return () => {
            // Remove listeners on unmount or before subscribing with new dependencies.
            unsubscribeRates()
            unsubscribeSelection()
        }
    }, [onShippingRateSuccess, onShippingRateSelectSuccess, setupIntegration])

    useEffect(() => {
        if (containerRef.current) {
            setupIntegration()
        }
    }, [setupIntegration, props.billing?.cartTotal?.value])

    // if payment gateway selected, disable place order button
    useTogglePlaceOrderButtonDisabled(activePaymentMethod)

    return (
        <>
            <ErrorMessage messages={errorMessages} />
            <LoadingMask isLoading={loadingState === 'loading'} showSpinner={true}>
                <div ref={containerRef} id={containerId}></div>
            </LoadingMask>
        </>
    )
}

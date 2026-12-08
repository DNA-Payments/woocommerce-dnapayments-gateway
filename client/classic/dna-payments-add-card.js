'use strict'

import 'whatwg-fetch'
import { requestAction } from '../common/api/request'
import { renderHostedFields } from './utils/render-hosted-fields'
import { createCardError, getSelectedPaymentGateway, createSetLoading, getPlaceOrderButton, setLoading, wrapMessage } from './utils/ui'
import { createPlaceOrder } from './utils/place-order'
import { getGlobalVariables } from './utils/data'
import { initPaymentComponent } from './utils/payment-component'
import { setNonces } from '../common/utils'
import { checkApplePayAvailability } from '../common/validater'
import { GATEWAY_ID_APPLE_PAY } from '../common/constants'

let hostedFieldsInstance = null

jQuery(function ($) {
    setNonces(window.wc_dna_params?.nonces)

    const $form = $('form#add_payment_method')
    const cardError = createCardError()
    const setFormLoading = createSetLoading($form)

    const { gatewayId, isHostedFields, isTestMode, paymentMethodsSettings } = getGlobalVariables()
    // Wallets allowed by the terminal and enabled in WooCommerce (see ConfigHelper::get_add_card_wallets).
    const addCardWallets = window.wc_dna_params.add_card_wallets || []

    // Verification payment data (amount 0, VERIFICATION) for the current customer. Each call
    // creates a new invoice ID, so it is fetched again right before a wallet payment starts.
    const requestSavingCardData = () => requestAction('get_payment_and_auth_data_for_saving_card')

    const fetchSavingCardData = async () => {
        const result = await requestSavingCardData()
        if (result.success) {
            return result.data
        }
        cardError.show(result.data.errors)
        return null
    }

    const placeOrder = createPlaceOrder({
        cardError,
        cards: [],
        allowSavingCards: false,
        setFormLoading,
        fetchPaymentData: fetchSavingCardData,
        onComplete: (result) => {
            if (result.redirect) {
                window.location.href = result.redirect
            }
        },
    })

    if ($form.length) {
        $form.on('submit', onSubmit)

        if (isHostedFields) {
            renderHostedFields({
                setFormLoading,
                onSuccess: (instance) => {
                    hostedFieldsInstance = instance
                    cardError.hide()
                },
                onError: (errMsg) => (errMsg ? cardError.show(errMsg) : cardError.hide()),
            })
        }

        if (addCardWallets.length) {
            renderWallets().catch((err) => console.error('DNA Payments: add card wallets render error', err))
        }
    }

    function onSubmit(e) {
        if (getSelectedPaymentGateway() === gatewayId) {
            e.preventDefault()
            placeOrder(hostedFieldsInstance)
            return false
        }
    }

    async function renderWallets() {
        const wallets = []

        for (const walletId of addCardWallets) {
            if (walletId !== GATEWAY_ID_APPLE_PAY || (await checkApplePayAvailability())) {
                wallets.push(walletId)
            }
        }

        if (!wallets.length) {
            return
        }

        const initialData = await fetchSavingCardData()
        if (!initialData) {
            return
        }

        $form.find('.wc-dnapayments-add-card-wallets').show()
        await Promise.all(wallets.map((walletId) => renderWallet(walletId, initialData)))
    }

    async function renderWallet(walletId, initialData) {
        const $container = $form.find('#' + walletId + '_container').show()

        const events = {
            onClick: () => {
                cardError.hide()
                setFormLoading(true)
            },
            // Fresh verification data for every attempt: a new invoice ID and auth token.
            // On failure the server's message is thrown, so the SDK's onError shows it once.
            onBeforeProcessPayment: async () => {
                const result = await requestSavingCardData()
                if (!result.success) {
                    setFormLoading(false)
                    const messages = [].concat(result.data?.errors || [])
                    throw new Error(messages.join(' ') || 'Card verification could not be started.')
                }
                const { paymentData, auth } = result.data
                return { paymentData, auth, token: auth?.access_token }
            },
            // The card itself is saved by the success-add-card webhook under the main
            // dnapayments gateway; the return URL shows the notice and the saved cards.
            onPaymentSuccess: () => {
                const returnUrl = initialData.paymentData?.paymentSettings?.returnUrl
                window.location.href = returnUrl || window.location.href
            },
            onCancel: () => {
                setFormLoading(false)
            },
            onError: (message) => {
                setFormLoading(false)
                cardError.show(message)
            },
        }

        setLoading($container, true)
        try {
            await initPaymentComponent(
                walletId,
                {
                    containerElement: $container[0],
                    events,
                    paymentData: initialData.paymentData,
                    environment: isTestMode ? 'sandbox' : 'production',
                    terminalId: window.wc_dna_params.terminal_id,
                    paymentMethodsSettings,
                },
                { paymentData: initialData.paymentData },
            )
        } catch (errMessage) {
            $container.addClass('has-error').html(wrapMessage(errMessage))
        }
        setLoading($container, false)
    }

    const placeOrderBtn = getPlaceOrderButton()
    if (placeOrderBtn && getSelectedPaymentGateway() === gatewayId) {
        placeOrderBtn.removeAttribute('disabled')
        window.__dnapaymentsReady = true
    }
})

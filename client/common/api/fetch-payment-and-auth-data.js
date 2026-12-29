import { requestAction } from './request'

export async function fetchPaymentAndAuthData(orderId, page, orderKey = '', isTokenRequired = true) {
    return await requestAction('get_payment_and_auth_data', {
        order_id: orderId,
        page,
        order_key: orderKey,
        is_token_required: isTokenRequired ? '1' : '0',
    })
}

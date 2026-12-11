import { logError } from './log'

let isRequested = false

/**
 * Downloads the SDK core before the customer pays.
 *
 * payment-api.js is only a loader: the core (runtime.js, vendors.js, payment-api-core.js) is
 * fetched on the first DNAPayments call. That used to be the configure() made once the order had
 * been created, so the payment window could not open until the download finished. Calling
 * configure() while the customer is still on the checkout form moves that wait ahead of the click.
 *
 * configure() only sets the fields it is given, so the full configuration sent at payment time
 * still applies.
 */
export function preloadSdk({ isTestMode }) {
    if (isRequested || typeof window.DNAPayments?.configure !== 'function') {
        return
    }

    isRequested = true

    const load = () => {
        try {
            window.DNAPayments.configure({ isTestMode })
        } catch (err) {
            logError(err, 'DNA Payments SDK preload failed')
        }
    }

    // Wait for the checkout itself to finish loading, then use an idle moment.
    const schedule = () => {
        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(load, { timeout: 2000 })
        } else {
            setTimeout(load, 200)
        }
    }

    if (document.readyState === 'complete') {
        schedule()
    } else {
        window.addEventListener('load', schedule, { once: true })
    }
}

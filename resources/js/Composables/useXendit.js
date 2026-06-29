import { ref } from 'vue';
import axios from 'axios';

export function useXendit() {
    const isChecking = ref(false);
    const paymentStatus = ref('pending'); // pending, paid, failed, expired
    let pollInterval = null;

    const startPolling = (orderReference, onPaid, onFailed) => {
        if (pollInterval) clearInterval(pollInterval);
        isChecking.value = true;

        const checkStatus = async () => {
            try {
                const response = await axios.get(`/orders/status/${orderReference}`);
                const status = response.data.payment_status;
                paymentStatus.value = status;

                if (status === 'paid') {
                    clearInterval(pollInterval);
                    isChecking.value = false;
                    if (onPaid) onPaid(response.data);
                } else if (status === 'failed' || status === 'expired') {
                    clearInterval(pollInterval);
                    isChecking.value = false;
                    if (onFailed) onFailed(response.data);
                }
            } catch (error) {
                console.error('Error checking payment status:', error);
            }
        };

        // Check immediately, then every 3 seconds
        checkStatus();
        pollInterval = setInterval(checkStatus, 3000);
    };

    const stopPolling = () => {
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
        isChecking.value = false;
    };

    return {
        isChecking,
        paymentStatus,
        startPolling,
        stopPolling
    };
}

const monthlyRateInput = document.querySelector('#monthly_rate');
const securityDepositInput = document.querySelector('#security_deposit');
const totalPaidInput = document.querySelector('[data-calculated-total]');

if (monthlyRateInput && securityDepositInput && totalPaidInput) {
    const updateTotalPaid = () => {
        const monthlyRate = Number.parseFloat(monthlyRateInput.value) || 0;
        const securityDeposit = Number.parseFloat(securityDepositInput.value) || 0;

        totalPaidInput.value = (monthlyRate + securityDeposit).toFixed(2);
    };

    monthlyRateInput.addEventListener('input', updateTotalPaid);
    securityDepositInput.addEventListener('input', updateTotalPaid);
    updateTotalPaid();
}

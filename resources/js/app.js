const monthlyRateInput = document.querySelector('#monthly_rate');
const securityDepositInput = document.querySelector('#security_deposit');
const totalPaidInput = document.querySelector('[data-calculated-total]');
const studentNameInput = document.querySelector('#student_name');

const themeToggleButtons = document.querySelectorAll('[data-theme-toggle]');

const updateThemeToggleButtons = () => {
    const isDarkMode = document.documentElement.dataset.theme === 'dark';

    themeToggleButtons.forEach((button) => {
        const nextTheme = isDarkMode ? 'light' : 'dark';
        button.textContent = isDarkMode ? 'Light mode' : 'Dark mode';
        button.setAttribute('aria-label', `Switch to ${nextTheme} mode`);
        button.setAttribute('aria-pressed', String(isDarkMode));
    });
};

themeToggleButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = nextTheme;
        window.localStorage.setItem('dormwise-theme', nextTheme);
        updateThemeToggleButtons();
    });
});

updateThemeToggleButtons();

if (studentNameInput) {
    studentNameInput.addEventListener('input', () => {
        studentNameInput.value = studentNameInput.value.replace(/[^\p{L} ]/gu, '');
    });
}

if (monthlyRateInput && securityDepositInput && totalPaidInput) {
    monthlyRateInput.max = '999999';
    securityDepositInput.max = '999999';

    const limitInputToMax = (input) => {
        if (input.value !== '' && Number(input.value) > Number(input.max)) {
            input.value = input.max;
        }
    };

    const updateTotalPaid = () => {
        limitInputToMax(monthlyRateInput);
        limitInputToMax(securityDepositInput);

        const monthlyRate = Number.parseFloat(monthlyRateInput.value) || 0;
        const securityDeposit = Number.parseFloat(securityDepositInput.value) || 0;

        totalPaidInput.value = (monthlyRate + securityDeposit).toFixed(2);
    };

    monthlyRateInput.addEventListener('input', updateTotalPaid);
    securityDepositInput.addEventListener('input', updateTotalPaid);
    updateTotalPaid();
}

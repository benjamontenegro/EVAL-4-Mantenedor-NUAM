document.addEventListener('DOMContentLoaded', () => {
    const grid = document.querySelector('.factor-grid');
    const modeInputs = document.querySelectorAll('input[name="capture_mode"]');
    const updateMode = () => {
        const mode = document.querySelector('input[name="capture_mode"]:checked')?.value || 'amount';
        if (grid) grid.dataset.mode = mode;
        grid?.querySelectorAll('.amount-field input').forEach((input) => { input.disabled = mode !== 'amount'; });
        grid?.querySelectorAll('.factor-field input').forEach((input) => { input.disabled = mode !== 'factor'; });
    };
    modeInputs.forEach((input) => input.addEventListener('change', updateMode));
    updateMode();

    document.querySelectorAll('[data-confirm]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!window.confirm(button.dataset.confirm)) event.preventDefault();
        });
    });
});

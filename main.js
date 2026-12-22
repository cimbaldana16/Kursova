// Меню на малих екранах
const menuButton = document.querySelector('.menu-button');
menuButton.addEventListener('click', () => {
    const open = document.body.classList.toggle('menu-open');
    menuButton.setAttribute('aria-expanded', open);
});

// Підтвердження перед видаленням
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Фільтри журналу застосовуються одразу після зміни
document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    form.addEventListener('change', () => form.requestSubmit());
});

// У формі користувача поле «Клас» потрібне лише учню, а «Діти» лише батькам
const userForm = document.querySelector('#user-form');
if (userForm) {
    const updateFields = () => {
        userForm.querySelectorAll('[data-for-role]').forEach((field) => {
            field.hidden = field.dataset.forRole !== userForm.elements.role.value;
        });
    };
    userForm.elements.role.addEventListener('change', updateFields);
    updateFields();
}

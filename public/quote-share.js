const button = document.querySelector('#copy-share-link');
const link = document.querySelector('#share-link');
const feedback = document.querySelector('#copy-feedback');

button.hidden = false;
button.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(link.value);
        feedback.textContent = 'Ссылка скопирована.';
    } catch {
        link.focus();
        link.select();
        feedback.textContent = 'Ссылка выделена. Скопируйте её вручную.';
    }
});

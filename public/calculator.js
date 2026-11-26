const form = document.querySelector('#calculator');
const container = document.querySelector('#constructions');
const template = document.querySelector('#construction-template');
const add = document.querySelector('#add-construction');
const client = document.querySelector('#client-select');
const newClient = document.querySelector('#new-client');
const discountLabel = document.querySelector('#discount-label');
const geometry = document.querySelector('#geometry');
const breakdown = document.querySelector('#breakdown');
const total = document.querySelector('#total');
const amounts = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 6 });
const currency = (value) => amounts.format(value) + ' ₽';
let pending = null;
let previewTimer;

function renumber() {
    const rows = Array.from(container.querySelectorAll('.construction'));
    rows.forEach((row, index) => {
        for (const number of row.querySelectorAll('[data-number]')) {
            number.textContent = index + 1;
        }
        const remove = row.querySelector('[data-remove]');
        remove.disabled = rows.length === 1;
        remove.setAttribute('aria-label', 'Убрать конструкцию ' + (index + 1));
        for (const field of row.querySelectorAll('[data-field]')) {
            const name = field.dataset.field;
            field.name = 'items[' + index + '][' + name + ']' + (name === 'work' ? '[]' : '');
        }
    });
    add.disabled = rows.length >= 20;
}

function updateDrawing() {
    const row = container.firstElementChild;
    if (!row) return;

    const width = row.querySelector('[data-field="width"]');
    const height = row.querySelector('[data-field="height"]');
    const shape = document.querySelector('#drawing-window');
    const ratio = width.validity.valid && height.validity.valid ? width.valueAsNumber / height.valueAsNumber : 1.4;
    const scale = Math.min(86, 158 / ratio);
    shape.style.setProperty('--diagram-width', Math.max(30, scale * ratio) + 'px');
    shape.style.setProperty('--diagram-height', Math.max(25, scale) + 'px');
    shape.dataset.type = row.querySelector('[data-field="type"]').value;
    document.querySelector('#drawing-width').textContent = width.validity.valid ? width.value + ' мм' : '';
    document.querySelector('#drawing-height').textContent = height.validity.valid ? height.value + ' мм' : '';
}

function updateFields() {
    newClient.hidden = client.value !== '';
    newClient.querySelector('input').disabled = newClient.hidden;
    newClient.querySelector('input').required = !newClient.hidden;
    const percent = form.elements.discount_type.value === 'percent';
    form.elements.discount_value.max = percent ? 100 : 1_000_000_000_000;
    discountLabel.textContent = percent ? 'Размер скидки, %' : 'Размер скидки, ₽';
}

function amountRow(label, amount) {
    const row = document.createElement('li');
    const name = document.createElement('span');
    const value = document.createElement('strong');
    name.textContent = label;
    value.textContent = amount;
    row.append(name, value);
    return row;
}

function constructionRow(label, items) {
    const amount = items.reduce((sum, line) => sum + line.amount, 0);
    const row = document.createElement('li');
    const details = document.createElement('details');
    const summary = document.createElement('summary');
    const list = document.createElement('ul');
    const title = document.createElement('span');
    title.textContent = label;
    const value = document.createElement('strong');
    value.textContent = currency(amount);
    summary.append(title, value);
    for (const item of items) {
        list.append(amountRow(item.label, currency(item.amount)));
    }
    details.append(summary, list);
    row.append(details);
    return row;
}

function render(result) {
    const area = result.constructions.reduce((sum, item) => sum + item.area, 0);
    geometry.textContent = 'Общая площадь ' + amounts.format(area) + ' м²';
    const open = Array.from(breakdown.querySelectorAll('details'), (item) => item.open);
    const groups = result.constructions.map(() => []);
    const services = [];
    for (const line of result.lines) {
        (line.group === null ? services : groups[line.group]).push(line);
    }
    const rows = result.constructions.map((item, index) => {
        const label = (index + 1) + '. ' + item.type + ' · ' + amounts.format(item.area) + ' м²';
        const row = constructionRow(label, groups[index]);
        row.firstElementChild.open = open[index] ?? false;
        return row;
    });
    for (const line of services) {
        rows.push(amountRow(line.label, currency(line.amount)));
    }
    if (result.discount.amount > 0) {
        rows.push(amountRow('Скидка', '−' + currency(result.discount.amount)));
    }
    breakdown.replaceChildren(...rows);
    total.textContent = currency(result.total);
}

function stopPreview() {
    window.clearTimeout(previewTimer);
    pending?.abort();
    pending = null;
}

function showPreviewError(message) {
    breakdown.replaceChildren();
    total.textContent = '—';
    geometry.textContent = message;
}

async function requestPreview() {
    const request = new AbortController();
    pending = request;
    try {
        const body = new FormData(form);
        for (const field of ['client', 'client_id', 'project', 'quote_form', 'edit_version']) {
            body.delete(field);
        }
        const response = await fetch(form.dataset.preview, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body,
            signal: request.signal,
        });
        const result = await response.json();
        if (request.signal.aborted) return;
        if (response.ok) {
            render(result);
        } else {
            showPreviewError(result.errors?.revision
                ? 'Прайс обновился. При сохранении вы увидите актуальную сумму.'
                : 'Предварительный расчёт недоступен. Проверьте введённые данные.');
        }
    } catch {
        if (!request.signal.aborted) showPreviewError('Предварительный расчёт недоступен.');
    } finally {
        if (pending === request) pending = null;
    }
}

function schedulePreview(delay = 0) {
    updateDrawing();
    stopPreview();
    const valid = [...container.querySelectorAll('input'), form.elements.discount_value]
        .every((field) => field.validity.valid);
    if (!valid) {
        showPreviewError('Проверьте размеры, количество и скидку.');
        return;
    }

    geometry.textContent = 'Пересчитываем стоимость…';
    if (delay > 0) {
        previewTimer = window.setTimeout(requestPreview, delay);
    } else {
        requestPreview();
    }
}

add.addEventListener('click', () => {
    container.append(template.content.cloneNode(true));
    renumber();
    container.lastElementChild.querySelector('select').focus();
    schedulePreview();
});
container.addEventListener('click', (event) => {
    const button = event.target.closest('[data-remove]');
    if (!button || button.disabled) return;
    button.closest('.construction').remove();
    renumber();
    add.focus();
    schedulePreview();
});
form.addEventListener('input', (event) => {
    updateFields();
    if (event.target !== client && !['client', 'project'].includes(event.target.name)) {
        schedulePreview(event.target.type === 'number' ? 50 : 0);
    }
});
form.addEventListener('submit', stopPreview);
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    updateFields();
    schedulePreview();
});
renumber();
updateFields();
schedulePreview();

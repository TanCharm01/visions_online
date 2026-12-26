// Some hosts refuse large uploads (Vercel: 4.5 MB for the whole request). Forms with
// data-max-upload-kb set have their photos scaled down in the browser until they fit.
// Everything is still checked and re-encoded on the server.

const SIDES = [2400, 1800, 1400, 1100, 900, 700];
const MIN_SHORT_SIDE = 300; // the server refuses portfolio photos smaller than this

async function shrink(file, maxBytes) {
    const image = await createImageBitmap(file);
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    const floor = Math.min(1, MIN_SHORT_SIDE / Math.min(image.width, image.height));

    try {
        for (const side of SIDES) {
            const scale = Math.max(floor, Math.min(1, side / Math.max(image.width, image.height)));
            canvas.width = Math.round(image.width * scale);
            canvas.height = Math.round(image.height * scale);
            context.fillStyle = '#fff'; // JPEG has no transparency
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);

            for (const quality of [0.85, 0.7]) {
                const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', quality));
                if (blob && blob.size <= maxBytes) {
                    return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
                }
            }
        }
    } finally {
        image.close();
    }

    throw new Error('Photo could not be made small enough');
}

async function fit(files, budget) {
    // Smallest first: what small photos leave unused goes to the larger ones.
    const order = files.map((file, index) => ({ file, index })).sort((a, b) => a.file.size - b.file.size);
    const result = [];
    let left = budget;

    for (const [done, { file, index }] of order.entries()) {
        const share = Math.floor(left / (order.length - done));
        result[index] = file.size <= share ? file : await shrink(file, share);
        left -= result[index].size;
    }

    return result;
}

function showError(form, message) {
    let error = form.querySelector('[data-shrink-error]');
    if (!error) {
        error = document.createElement('span');
        error.className = 'errt';
        error.dataset.shrinkError = '';
        error.setAttribute('role', 'alert');
        error.style.cssText = 'display:block;margin-top:10px';
        form.querySelector('.drop').after(error);
    }
    error.textContent = message;
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    const budget = Number(form.dataset.maxUploadKb) * 1024;
    const input = form.querySelector('input[type="file"]');
    if (!budget || !input) {
        return;
    }

    const files = [...input.files];
    if (files.reduce((sum, file) => sum + file.size, 0) <= budget) {
        return;
    }

    event.preventDefault();
    if (form.dataset.shrinking) {
        return; // a second click while the photos are being prepared
    }
    form.dataset.shrinking = '1';
    const button = form.querySelector('button[type="submit"]');
    const label = button.textContent;
    button.textContent = 'Preparing photos…';

    try {
        const transfer = new DataTransfer();
        (await fit(files, budget)).forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
        form.submit();
    } catch {
        showError(form, 'These photos are too large to upload together. Choose fewer, or smaller JPG, PNG or WebP photos.');
        button.textContent = label;
        delete form.dataset.shrinking;
    }
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

function showToast(message, tone = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast-enter rounded-xl border px-4 py-3 text-sm font-semibold shadow-lg ${
        tone === 'error'
            ? 'border-red-200 bg-white text-red-700'
            : 'border-[#FBCFE8] bg-white text-[#DB2777]'
    }`;
    toast.textContent = message;
    container.appendChild(toast);
    window.setTimeout(() => toast.remove(), 3200);
}

async function jsonFetch(url, options = {}) {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');
    if (csrfToken) headers.set('X-CSRF-TOKEN', csrfToken);

    const response = await fetch(url, { ...options, headers });
    if (!response.ok) {
        let message = 'Something went wrong.';
        try {
            const payload = await response.json();
            message = payload.message || Object.values(payload.errors || {}).flat()[0] || message;
        } catch (_) {}
        throw new Error(message);
    }

    return response.status === 204 ? null : response.json();
}

document.querySelectorAll('[data-like-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button');
        const count = button.querySelector('.like-count');
        const icon = button.querySelector('.heart-icon');
        const previousLiked = button.dataset.liked === '1';
        const previousCount = Number(count.textContent);

        button.dataset.liked = previousLiked ? '0' : '1';
        icon.textContent = previousLiked ? '♡' : '♥';
        count.textContent = String(Math.max(0, previousCount + (previousLiked ? -1 : 1)));
        button.setAttribute('aria-label', previousLiked ? 'Like Pin' : 'Unlike Pin');

        try {
            const payload = await jsonFetch(form.action, { method: 'POST', body: new FormData(form) });
            button.dataset.liked = payload.liked ? '1' : '0';
            icon.textContent = payload.liked ? '♥' : '♡';
            count.textContent = String(payload.likes_count);
            showToast(payload.liked ? 'Liked' : 'Like removed');
        } catch (error) {
            button.dataset.liked = previousLiked ? '1' : '0';
            icon.textContent = previousLiked ? '♥' : '♡';
            count.textContent = String(previousCount);
            showToast(error.message, 'error');
        }
    });
});

document.querySelectorAll('[data-save-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button');
        const icon = button.querySelector('.bookmark-icon');
        const previousSaved = button.dataset.saved === '1';

        button.dataset.saved = previousSaved ? '0' : '1';
        icon.textContent = previousSaved ? '◇' : '◆';
        button.setAttribute('aria-label', previousSaved ? 'Save Pin' : 'Unsave Pin');

        try {
            const payload = await jsonFetch(form.action, { method: 'POST', body: new FormData(form) });
            button.dataset.saved = payload.saved ? '1' : '0';
            icon.textContent = payload.saved ? '◆' : '◇';
            showToast(payload.saved ? 'Saved' : 'Removed from saved');
        } catch (error) {
            button.dataset.saved = previousSaved ? '1' : '0';
            icon.textContent = previousSaved ? '◆' : '◇';
            showToast(error.message, 'error');
        }
    });
});

async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
    } catch (_) {
        const input = document.createElement('textarea');
        input.value = text;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        input.remove();
    }
}

document.querySelectorAll('[data-copy-link]').forEach((button) => {
    button.addEventListener('click', async () => {
        await copyText(button.dataset.copyLink);
        showToast('Link copied');
    });
});

const collectionModal = document.getElementById('collection-modal');
const collectionOptions = document.getElementById('collection-options');
const quickCreateCollection = document.getElementById('quick-create-collection');
let activePinId = null;

function closeCollectionModal() {
    collectionModal?.classList.add('hidden');
    collectionModal?.classList.remove('flex');
}

document.querySelectorAll('[data-close-collection-modal]').forEach((button) => {
    button.addEventListener('click', closeCollectionModal);
});

collectionModal?.addEventListener('click', (event) => {
    if (event.target === collectionModal) closeCollectionModal();
});

document.querySelectorAll('[data-open-collection-modal]').forEach((button) => {
    button.addEventListener('click', async () => {
        activePinId = button.dataset.openCollectionModal;
        const assignedIds = new Set((button.dataset.collectionIds || '').split(',').filter(Boolean));
        collectionOptions.innerHTML = '<p class="py-4 text-center text-sm text-[#71717A]">Loading collections...</p>';
        collectionModal?.classList.remove('hidden');
        collectionModal?.classList.add('flex');

        try {
            const payload = await jsonFetch('/collections');
            if (!payload.collections.length) {
                collectionOptions.innerHTML = '<p class="rounded-xl bg-[#FAFAFA] px-3 py-4 text-center text-sm text-[#71717A]">Create your first collection below.</p>';
                return;
            }

            collectionOptions.innerHTML = payload.collections.map((collection) => `
                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-[#EFEFEF] px-3 py-3 hover:border-[#FBCFE8] hover:bg-[#FDF2F8]">
                    <span class="font-semibold">${escapeHtml(collection.name)}</span>
                    <input type="checkbox" data-modal-collection-id="${collection.id}" ${assignedIds.has(String(collection.id)) ? 'checked' : ''} class="h-4 w-4 accent-[#EC4899]">
                </label>
            `).join('');

            collectionOptions.querySelectorAll('[data-modal-collection-id]').forEach((checkbox) => {
                checkbox.addEventListener('change', async () => {
                    const collectionId = checkbox.dataset.modalCollectionId;
                    checkbox.disabled = true;
                    try {
                        if (checkbox.checked) {
                            await jsonFetch(`/collections/${collectionId}/pins/${activePinId}`, { method: 'POST' });
                            showToast('Added to collection');
                        } else {
                            await jsonFetch(`/collections/${collectionId}/pins/${activePinId}`, { method: 'DELETE' });
                            showToast('Removed from collection');
                        }
                        document.querySelectorAll(`[data-open-collection-modal="${activePinId}"]`).forEach((trigger) => {
                            const ids = new Set((trigger.dataset.collectionIds || '').split(',').filter(Boolean));
                            checkbox.checked ? ids.add(collectionId) : ids.delete(collectionId);
                            trigger.dataset.collectionIds = [...ids].join(',');
                        });
                    } catch (error) {
                        checkbox.checked = !checkbox.checked;
                        showToast(error.message, 'error');
                    } finally {
                        checkbox.disabled = false;
                    }
                });
            });
        } catch (error) {
            collectionOptions.innerHTML = '';
            showToast(error.message, 'error');
        }
    });
});

quickCreateCollection?.addEventListener('submit', async (event) => {
    event.preventEvent?.();
    event.preventDefault();
    if (!activePinId) return;

    const submit = quickCreateCollection.querySelector('button[type="submit"]');
    submit.disabled = true;
    try {
        const payload = await jsonFetch('/collections', {
            method: 'POST',
            body: new FormData(quickCreateCollection),
        });
        await jsonFetch(`/collections/${payload.collection.id}/pins/${activePinId}`, { method: 'POST' });
        quickCreateCollection.reset();
        showToast('Collection created and Pin added');
        const trigger = document.querySelector(`[data-open-collection-modal="${activePinId}"]`);
        if (trigger) {
            const ids = new Set((trigger.dataset.collectionIds || '').split(',').filter(Boolean));
            ids.add(String(payload.collection.id));
            trigger.dataset.collectionIds = [...ids].join(',');
        }
        closeCollectionModal();
    } catch (error) {
        showToast(error.message, 'error');
    } finally {
        submit.disabled = false;
    }
});

function escapeHtml(value) {
    const element = document.createElement('span');
    element.textContent = value;
    return element.innerHTML;
}

function setupInfiniteScroll(containerId, buttonId) {
    const container = document.getElementById(containerId);
    const button = document.getElementById(buttonId);
    if (!container) return;

    let loading = false;
    const skeleton = document.getElementById('feed-skeleton');

    async function loadMore() {
        if (loading || container.dataset.hasMore !== '1') return;
        loading = true;
        button?.setAttribute('disabled', 'true');
        skeleton?.classList.remove('hidden');

        const url = new URL(window.location.href);
        url.searchParams.set('page', container.dataset.nextPage);

        try {
            const payload = await jsonFetch(url.toString());
            const template = document.createElement('div');
            template.innerHTML = payload.html;

            const renderedIds = new Set([...container.querySelectorAll('[data-pin-id]')].map((node) => node.dataset.pinId));
            template.querySelectorAll('[data-pin-id]').forEach((node) => {
                if (!renderedIds.has(node.dataset.pinId)) container.appendChild(node);
            });

            container.dataset.nextPage = String(payload.next_page);
            container.dataset.hasMore = payload.has_more ? '1' : '0';
            if (!payload.has_more) button?.remove();
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            loading = false;
            button?.removeAttribute('disabled');
            skeleton?.classList.add('hidden');
        }
    }

    button?.addEventListener('click', loadMore);
    if ('IntersectionObserver' in window && button) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) loadMore();
        }, { rootMargin: '300px' });
        observer.observe(button);
    }
}

setupInfiniteScroll('feed-container', 'feed-load-more-button');
setupInfiniteScroll('explore-container', 'explore-load-more-button');

document.querySelectorAll('[data-image-input]').forEach((input) => {
    const preview = document.querySelector(input.dataset.imagePreview);
    const dropzone = input.closest('[data-dropzone]');
    if (!preview) return;

    const showPreview = (file) => {
        if (!file || !file.type.startsWith('image/')) return;
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    };

    input.addEventListener('change', () => showPreview(input.files?.[0]));
    dropzone?.addEventListener('dragover', (event) => {
        event.preventEvent?.();
        event.preventDefault();
        dropzone.classList.add('border-[#EC4899]', 'bg-[#FDF2F8]');
    });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('border-[#EC4899]', 'bg-[#FDF2F8]'));
    dropzone?.addEventListener('drop', (event) => {
        event.preventEvent?.();
        event.preventDefault();
        dropzone.classList.remove('border-[#EC4899]', 'bg-[#FDF2F8]');
        const file = event.dataTransfer?.files?.[0];
        if (file) showPreview(file);
    });
});

document.querySelectorAll('[data-tag-input]').forEach((input) => {
    const preview = document.querySelector(input.dataset.tagPreview);
    if (!preview) return;

    const renderTags = () => {
        const names = [...new Set(
            (input.value || '')
                .split(/[,\s#]+/)
                .map((name) => name.trim().toLowerCase())
                .filter(Boolean),
        )].slice(0, 20);
        preview.innerHTML = names.map((name) => `<span class="rounded-full border border-[#FBCFE8] bg-[#FDF2F8] px-2.5 py-1 text-xs text-[#DB2777]">#${escapeHtml(name)}</span>`).join('');
    };

    input.addEventListener('input', renderTags);
    renderTags();
});

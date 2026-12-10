const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

function showToast(message, tone = 'success', action = null) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast-enter flex items-center justify-between gap-4 rounded-xl border px-4 py-3 text-sm font-semibold shadow-lg ${
        tone === 'error'
            ? 'border-red-200 bg-white text-red-700'
            : 'border-[#FBCFE8] bg-white text-[#DB2777]'
    }`;
    const text = document.createElement('span');
    text.textContent = message;
    toast.appendChild(text);

    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'shrink-0 rounded-full bg-[#FDF2F8] px-3 py-1 font-bold text-[#DB2777] hover:bg-[#FBCFE8]';
        button.textContent = action.label;
        button.addEventListener('click', async () => {
            button.disabled = true;
            await action.run();
            toast.remove();
        });
        toast.appendChild(button);
    }

    container.appendChild(toast);
    window.setTimeout(() => toast.remove(), action ? 6000 : 3200);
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
        const error = new Error(message);
        error.status = response.status;
        throw error;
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

const pinHideTimers = new WeakMap();

document.addEventListener('click', async (event) => {
    const feedbackButton = event.target.closest('[data-not-interested]');
    if (feedbackButton) {
        event.preventDefault();
        feedbackButton.disabled = true;
        const pinId = feedbackButton.closest('[data-pin-id]')?.dataset.pinId;
        const cards = [...document.querySelectorAll(`[data-pin-id="${pinId}"]`)];

        try {
            await jsonFetch(feedbackButton.dataset.url, { method: 'POST' });
            feedbackButton.closest('details')?.removeAttribute('open');

            cards.forEach((card) => {
                card.style.transition = 'opacity 240ms ease, transform 240ms ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(.96)';
                pinHideTimers.set(card, window.setTimeout(() => {
                    card.hidden = true;
                }, 240));
            });

            showToast('Pin hidden from your feed.', 'success', {
                label: 'Undo',
                run: async () => {
                    try {
                        await jsonFetch(feedbackButton.dataset.url, {
                            method: 'DELETE',
                        });
                        cards.forEach((card) => {
                            window.clearTimeout(pinHideTimers.get(card));
                            card.hidden = false;
                            requestAnimationFrame(() => {
                                card.style.opacity = '';
                                card.style.transform = '';
                                card.style.transition = '';
                            });
                        });
                        feedbackButton.disabled = false;
                        showToast('Pin restored.');
                    } catch (error) {
                        showToast(error.message, 'error');
                    }
                },
            });
        } catch (error) {
            feedbackButton.disabled = false;
            showToast(error.message, 'error');
        }

        return;
    }

    const revealButton = event.target.closest('[data-pin-reveal]');
    if (!revealButton) return;

    revealButton.disabled = true;
    try {
        const payload = await jsonFetch(revealButton.dataset.url, { method: 'POST' });
        const revealContainer = revealButton.closest('[data-pin-reveal-container]');
        const image = revealContainer?.querySelector('[data-limited-pin-image]');
        image?.classList.remove('blur-xl', 'scale-105');
        revealContainer?.querySelector('[data-reveal-overlay]')?.remove();
    } catch (error) {
        if (error.status === 409) {
            revealButton.replaceWith(Object.assign(document.createElement('span'), {
                className: 'font-bold text-[#9F1239]',
                textContent: 'View limit reached',
            }));
        } else {
            revealButton.disabled = false;
        }
        showToast(error.message, 'error');
    }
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

const storyViewer = document.getElementById('story-viewer');
const storyProgress = storyViewer?.querySelector('[data-story-progress]');
const storyImage = storyViewer?.querySelector('[data-story-image]');
const storyOwner = storyViewer?.querySelector('[data-story-owner]');
const storyCaption = storyViewer?.querySelector('[data-story-caption]');
const storyDeleteButton = storyViewer?.querySelector('[data-story-delete]');
let activeStoryIds = [];
let activeStoryIndex = 0;
let activeStoryTrigger = null;
let viewedStoryIds = new Set();
let storyTimer = null;
let storyRequestToken = 0;

function closeStoryViewer() {
    window.clearTimeout(storyTimer);
    storyRequestToken++;
    storyViewer?.classList.add('hidden');
    storyViewer?.classList.remove('flex');
}

function renderStoryProgress(index) {
    if (!storyProgress) return;
    storyProgress.replaceChildren();

    activeStoryIds.forEach((_, barIndex) => {
        const bar = document.createElement('span');
        bar.className = 'h-1 flex-1 overflow-hidden rounded-full bg-white/40';
        const fill = document.createElement('span');
        fill.className = 'block h-full bg-white';
        fill.style.width = barIndex < index ? '100%' : '0%';
        bar.appendChild(fill);
        storyProgress.appendChild(bar);
    });
}

async function showStory(index) {
    window.clearTimeout(storyTimer);
    if (index >= activeStoryIds.length) {
        closeStoryViewer();
        return;
    }
    if (index < 0) return;

    activeStoryIndex = index;
    renderStoryProgress(index);
    const requestToken = ++storyRequestToken;
    const storyId = activeStoryIds[index];
    const viewUrl = storyViewer.dataset.storyViewTemplate.replace('__STORY__', storyId);

    try {
        const payload = await jsonFetch(viewUrl, { method: 'POST' });
        if (requestToken !== storyRequestToken) return;

        storyImage.onerror = () => {
            storyImage.onerror = null;
            storyImage.src = storyViewer.dataset.storyPlaceholder;
        };
        storyImage.src = payload.image_url;
        storyImage.alt = payload.caption || `${payload.owner_name}'s story`;
        storyOwner.textContent = payload.owner_name;
        storyCaption.textContent = payload.caption || '';
        storyDeleteButton.dataset.url = payload.delete_url;
        storyDeleteButton.classList.toggle('hidden', !payload.is_owner);
        viewedStoryIds.add(String(payload.id));
        if (activeStoryIds.every((id) => viewedStoryIds.has(id))) {
            const ring = activeStoryTrigger?.firstElementChild;
            ring?.classList.remove('bg-gradient-to-tr', 'from-[#EC4899]', 'to-[#F43F5E]');
            ring?.classList.add('bg-gray-300');
        }

        const currentBar = storyProgress.children[index]?.firstElementChild;
        if (currentBar) {
            requestAnimationFrame(() => {
                currentBar.style.transition = 'width 5s linear';
                currentBar.style.width = '100%';
            });
        }
        storyTimer = window.setTimeout(() => showStory(index + 1), 5000);
    } catch (error) {
        if (requestToken === storyRequestToken) {
            showToast(error.message, 'error');
            closeStoryViewer();
        }
    }
}

document.addEventListener('click', async (event) => {
    const storyTrigger = event.target.closest('[data-story-open]');
    if (storyTrigger) {
        activeStoryTrigger = storyTrigger;
        activeStoryIds = storyTrigger.dataset.storyIds.split(',').filter(Boolean);
        if (activeStoryIds.length) {
            storyViewer.classList.remove('hidden');
            storyViewer.classList.add('flex');
            showStory(0);
        }
        return;
    }

    if (event.target.closest('[data-story-close]') || event.target === storyViewer) {
        closeStoryViewer();
        return;
    }

    if (event.target.closest('[data-story-next]')) {
        showStory(activeStoryIndex + 1);
        return;
    }

    if (event.target.closest('[data-story-previous]')) {
        showStory(Math.max(0, activeStoryIndex - 1));
        return;
    }

    const deleteStoryButton = event.target.closest('[data-story-delete]');
    if (deleteStoryButton && !deleteStoryButton.classList.contains('hidden')) {
        if (!window.confirm('Delete this story?')) return;
        deleteStoryButton.disabled = true;
        try {
            await jsonFetch(deleteStoryButton.dataset.url, { method: 'DELETE' });
            activeStoryIds.splice(activeStoryIndex, 1);
            showToast('Story deleted.');
            if (activeStoryIds.length) {
                activeStoryIndex = Math.min(activeStoryIndex, activeStoryIds.length - 1);
                showStory(activeStoryIndex);
            } else {
                closeStoryViewer();
                window.location.reload();
            }
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            deleteStoryButton.disabled = false;
        }
    }
});

document.addEventListener('keydown', (event) => {
    if (!storyViewer || storyViewer.classList.contains('hidden')) return;
    if (event.key === 'Escape') closeStoryViewer();
    if (event.key === 'ArrowRight') showStory(activeStoryIndex + 1);
    if (event.key === 'ArrowLeft') showStory(Math.max(0, activeStoryIndex - 1));
});

document.querySelectorAll('[data-story-upload-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = form.querySelector('button[type="submit"]');
        submit.disabled = true;

        try {
            await jsonFetch(form.action, {
                method: 'POST',
                body: new FormData(form),
            });
            form.reset();
            showToast('Story shared.');
            window.setTimeout(() => window.location.reload(), 500);
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            submit.disabled = false;
        }
    });
});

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

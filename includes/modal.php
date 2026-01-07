<div class="modal-overlay" id="single-art-modal">
    <div class="modal-container">
        <button class="modal-close" id="modal-close">
            <i class="fas fa-times"></i>
        </button>

        <div class="modal-content" id="modal-content">
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Loading artwork...</p>
            </div>
        </div>
    </div>
</div>

<script>
    function openArtModal(artId) {
        const modal = document.getElementById('single-art-modal');
        const content = document.getElementById('modal-content');

        console.log('Opening modal for artId:', artId);
        console.log('Fetching from:', `/api/get-art.php?id=${artId}`);

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';

        content.innerHTML = `
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading artwork...</p>
        </div>
    `;

        fetch(`/api/get-art.php?id=${artId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const art = data.art;
                    content.innerHTML = generateArtModalHTML(art);
                    initModalButtons(art);
                } else {
                    content.innerHTML = `
                    <div class="loading-spinner">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>Error loading artwork</p>
                        <button class="btn-modal" onclick="closeArtModal()">Close</button>
                    </div>
                `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                content.innerHTML = `
                <div class="loading-spinner">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Connection error</p>
                    <button class="btn-modal" onclick="closeArtModal()">Close</button>
                </div>
            `;
            });
    }

    function generateArtModalHTML(art) {
        const date = new Date(art.created_at).toLocaleDateString('pl-PL', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        return `
        <div class="art-details-container">
            <div class="art-image-column">
                <img src="${art.image_url}" alt="${art.prompt}" class="art-image-full" onerror="this.src='assets/placeholder/art_1.jpg'">
            </div>
            
            <div class="art-info-column">
                <div class="art-header">
                    <h2 class="art-title">AI Generated Art</h2>
                    <div class="art-meta-grid">
                        <div class="meta-item">
                            <span class="meta-label">Author</span>
                            <span class="meta-value">${art.user_id ? art.user_id.substring(0, 16) + '...' : 'anonymous'}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Date</span>
                            <span class="meta-value">${date}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Style</span>
                            <span class="meta-value">${art.style || 'Not specified'}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Collection</span>
                            <span class="meta-value">${art.collection || 'General'}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Likes</span>
                            <span class="meta-value">
                                <i class="fas fa-heart" style="color: #ef4444;"></i>
                                <span id="modal-likes-count-${art.generation_id}">${art.likes_count || 0}</span>
                            </span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">ID</span>
                            <span class="meta-value">#${art.generation_id}</span>
                        </div>
                    </div>
                </div>
                
                <div class="art-prompt-full">
                    <span class="prompt-label">Full Prompt</span>
                    <p class="prompt-text">${art.prompt}</p>
                </div>
                
                <div class="art-actions">
                    <button class="btn-modal btn-like" data-art-id="${art.generation_id}" id="like-btn-${art.generation_id}">
                        <i class="far fa-heart"></i>
                        Like (<span class="like-count" data-art-id="${art.generation_id}">${art.likes_count || 0}</span>)
                    </button>
                    <button class="btn-modal" onclick="copyGalleryLink(${art.generation_id})">
                        <i class="fas fa-copy"></i> Copy link
                    </button>
                    <a href="${art.image_url}" class="btn-modal" download>
                        <i class="fas fa-download"></i> Download
                    </a>
                    <button class="btn-modal primary" onclick="useAsInspiration('${art.prompt.replace(/'/g, "\\'")}', '${art.style || ''}')">
                        <i class="fas fa-lightbulb"></i> Use as inspiration
                    </button>
                </div>
            </div>
        </div>
    `;
    }

    function initModalButtons(art) {
        const likeBtn = document.getElementById(`like-btn-${art.generation_id}`);
        if (likeBtn) {
            if (window.likeManager && window.likeManager.userLikes) {
                const isLiked = window.likeManager.userLikes.has(art.generation_id.toString());
                if (isLiked) {
                    updateLikeButtonState(likeBtn, true);
                }
            }

            document.addEventListener('likeUpdated', function (e) {
                if (e.detail.artId === art.generation_id.toString()) {
                    updateModalLikeCount(art.generation_id, e.detail.count, e.detail.isLiked);
                }
            });
        }
    }

    function updateModalLikeCount(artId, count, isLiked) {
        const likeBtn = document.getElementById(`like-btn-${artId}`);
        if (likeBtn) {
            updateLikeButtonState(likeBtn, isLiked);
            const likeCountSpan = likeBtn.querySelector('.like-count');
            if (likeCountSpan) {
                likeCountSpan.textContent = count;
            }
        }

        const metaLikes = document.getElementById(`modal-likes-count-${artId}`);
        if (metaLikes) {
            metaLikes.textContent = count;
        }
    }

    function updateLikeButtonState(button, isLiked) {
        const icon = button.querySelector('i');
        if (icon) {
            icon.className = isLiked ? 'fas fa-heart' : 'far fa-heart';
        }
        button.classList.toggle('liked', isLiked);
    }

    function likeArtDirect(artId) {
        fetch('/api/handle-like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                art_id: artId,
                action: 'like',
                user_id: window.userId || 'anonymous'
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateLikeInModal(artId, data.user_liked, data.likes_count);
                }
            });
    }

    function updateLikeButtonState(button, isLiked) {
        const icon = button.querySelector('i');
        if (icon) {
            icon.className = isLiked ? 'fas fa-heart' : 'far fa-heart';
        }
        button.classList.toggle('liked', isLiked);
    }

    function updateLikeInModal(artId, liked, count) {
        const likeBtn = document.getElementById(`like-btn-${artId}`);
        const likeCount = document.getElementById(`like-count-${artId}`);

        if (likeBtn) updateLikeButtonState(likeBtn, liked);
        if (likeCount) likeCount.textContent = count;

        if (window.likeManager) {
            window.likeManager.userLikes[liked ? 'add' : 'delete'](artId.toString());
            window.likeManager.saveUserLikes();
            window.likeManager.updateAllCounters(artId, count);
        }
    }

    function copyGalleryLink(artId) {
        const galleryUrl = `${window.location.origin}/gallery.php?view=${artId}`;

        navigator.clipboard.writeText(galleryUrl)
            .then(() => {
                showToast('Link to gallery copied!', 'success');
            })
            .catch(err => {
                console.error('Copy failed:', err);
                showToast('Failed to copy link', 'error');
            });
    }

    function showToast(message, type = 'info') {
        document.querySelectorAll('.toast').forEach(toast => toast.remove());

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;

        document.body.appendChild(toast);

        setTimeout(() => toast.classList.add('show'), 10);

        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 300);
        }, 3000);
    }

    function closeArtModal() {
        const modal = document.getElementById('single-art-modal');
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    document.getElementById('modal-close').addEventListener('click', closeArtModal);
    document.getElementById('single-art-modal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeArtModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeArtModal();
        }
    });

    function shareArt(imageUrl, prompt) {
        if (navigator.share) {
            navigator.share({
                title: 'AI Generated Art',
                text: prompt.substring(0, 100) + '...',
                url: window.location.origin + '/' + imageUrl
            });
        } else {
            navigator.clipboard.writeText(window.location.origin + '/' + imageUrl + '\n\n' + prompt);
            alert('Link copied to clipboard!');
        }
    }
</script>
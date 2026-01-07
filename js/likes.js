// likes.js - Globalny system like'ów - FIXED VERSION
class LikeManager {
    constructor() {
        this.userLikes = new Set(); // Przechowuje które dzieła użytkownik polubił
        this.pendingRequests = new Map(); // Zapobiega wielokrotnym kliknięciom
        this.baseUrl = window.location.pathname.includes('/pages/') ? '../' : './';
        this.loadUserLikes();
        this.initGlobalListener();
        this.updateAllLikeStates(); // Ustawia początkowe stany przycisków
    }
    
    // Załaduj polubione dzieła z localStorage
    loadUserLikes() {
        const saved = localStorage.getItem('neurogallery_user_likes');
        if (saved) {
            try {
                const likesArray = JSON.parse(saved);
                this.userLikes = new Set(likesArray);
                console.log('Loaded user likes:', likesArray);
            } catch(e) {
                console.error('Error loading user likes:', e);
            }
        }
    }
    
    // Zapisz polubione dzieła do localStorage
    saveUserLikes() {
        const likesArray = Array.from(this.userLikes);
        localStorage.setItem('neurogallery_user_likes', JSON.stringify(likesArray));
    }
    
    initGlobalListener() {
        document.addEventListener('click', (e) => {
            const likeBtn = e.target.closest('.btn-like');
            if (likeBtn && !likeBtn.classList.contains('processing')) {
                e.preventDefault();
                e.stopPropagation();
                this.handleLikeClick(likeBtn);
            }
        });
    }
    
    async handleLikeClick(button) {
        const artId = button.dataset.artId;
        if (!artId) {
            console.error('No art_id found on button');
            return;
        }
        
        // Zapobiegaj wielokrotnym kliknięciom
        if (this.pendingRequests.has(artId)) {
            console.log('Request already in progress for', artId);
            return;
        }
        
        const isPlaceholder = artId.includes('placeholder');
        const currentLiked = this.userLikes.has(artId);
        const newLiked = !currentLiked;
        const action = newLiked ? 'like' : 'unlike';
        
        console.log(`Like action: ${action} for ${artId}, was ${currentLiked}`);
        
        // 1. Natychmiastowa zmiana UI dla WSZYSTKICH przycisków
        this.userLikes[newLiked ? 'add' : 'delete'](artId);
        this.updateLikeStateForArt(artId, newLiked);
        
        // 2. Zapisz zmiany
        this.saveUserLikes();
        
        // 3. Wyślij do serwera (jeśli nie placeholder)
        if (!isPlaceholder) {
            this.pendingRequests.set(artId, true);
            
            try {
                const result = await this.sendToServer(artId, action);
                
                if (result.success) {
                    // 4. Zaktualizuj liczniki z serwera (dokładna wartość)
                    this.updateAllCounters(artId, result.likes_count);
                } else {
                    // 5. Cofnij jeśli błąd
                    console.error('Server error:', result.error);
                    this.revertLikeState(artId, currentLiked);
                }
            } catch (error) {
                // 6. Cofnij jeśli błąd sieci
                console.error('Network error:', error);
                this.revertLikeState(artId, currentLiked);
            } finally {
                this.pendingRequests.delete(artId);
                button.classList.remove('processing');
            }
        } else {
            // Dla placeholderów - tylko lokalnie
            this.updatePlaceholderCount(artId, newLiked);
            button.classList.remove('processing');
        }
    }
    
    async sendToServer(artId, action) {
        const response = await fetch(`${this.baseUrl}api/handle-like.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                art_id: artId,
                action: action,
                user_id: window.userId || 'anonymous'
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return await response.json();
    }
    
    // Aktualizuje stan like (ikona) dla WSZYSTKICH przycisków danego dzieła
    updateLikeStateForArt(artId, isLiked) {
        const allButtons = document.querySelectorAll(`.btn-like[data-art-id="${artId}"]`);
        allButtons.forEach(button => {
            this.updateButtonState(button, isLiked);
        });
    }
    
    // Aktualizuje pojedynczy przycisk
    updateButtonState(button, isLiked) {
        const icon = button.querySelector('i');
        if (icon) {
            icon.className = isLiked ? 'fas fa-heart' : 'far fa-heart';
        }
        
        // Animacja
        button.style.transform = 'scale(1.1)';
        button.style.transition = 'transform 0.2s ease';
        setTimeout(() => {
            button.style.transform = 'scale(1)';
        }, 200);
        
        // Klasa CSS dla stylowania
        if (isLiked) {
            button.classList.add('liked');
        } else {
            button.classList.remove('liked');
        }
    }
    
    // Aktualizuje wszystkie liczniki danego dzieła
    // Aktualizuje wszystkie liczniki danego dzieła
updateAllCounters(artId, exactCount) {
    // Wszystkie span.like-count
    const allCountSpans = document.querySelectorAll(`.like-count[data-art-id="${artId}"]`);
    allCountSpans.forEach(span => {
        span.textContent = exactCount;
    });
    
    // Wszystkie przyciski (dla tekstu w przycisku)
    const allButtons = document.querySelectorAll(`.btn-like[data-art-id="${artId}"]`);
    allButtons.forEach(button => {
        const spanInButton = button.querySelector('.like-count');
        if (spanInButton) {
            spanInButton.textContent = exactCount;
        }
    });
    
    // Emit event dla modala
    const isLiked = this.userLikes.has(artId.toString());
    const likeEvent = new CustomEvent('likeUpdated', {
        detail: {
            artId: artId.toString(),
            count: exactCount,
            isLiked: isLiked
        }
    });
    document.dispatchEvent(likeEvent);
}
    
    // Dla placeholderów
    updatePlaceholderCount(artId, isLiked) {
        const allCountSpans = document.querySelectorAll(`.like-count[data-art-id="${artId}"]`);
        allCountSpans.forEach(span => {
            let current = parseInt(span.textContent) || 0;
            let newCount = isLiked ? current + 1 : Math.max(0, current - 1);
            span.textContent = newCount;
            
            // Zapisz w localStorage dla placeholderów
            const placeholderData = JSON.parse(localStorage.getItem('neurogallery_placeholder_counts') || '{}');
            placeholderData[artId] = newCount;
            localStorage.setItem('neurogallery_placeholder_counts', JSON.stringify(placeholderData));
        });
    }
    
    // Cofnięcie zmiany w przypadku błędu
    revertLikeState(artId, originalState) {
        this.userLikes[originalState ? 'add' : 'delete'](artId);
        this.saveUserLikes();
        this.updateLikeStateForArt(artId, originalState);
    }
    
    // Ustawia początkowe stany wszystkich przycisków na stronie
    updateAllLikeStates() {
        console.log('Setting initial like states for', this.userLikes.size, 'items');
        this.userLikes.forEach(artId => {
            this.updateLikeStateForArt(artId, true);
        });
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.likeManager = new LikeManager();
    console.log('LikeManager initialized - fixed version');
});
// generator.js - IMPROVED VERSION WITH PROGRESS BAR
class ArtGenerator {
    constructor() {
        this.selectedStyle = 'Photorealistic';
        this.apiUrl = this.getApiUrl();
        this.progressInterval = null;
        this.init();
        this.loadInspiration();
    }
    
    getApiUrl() {
        if (window.location.pathname.endsWith('index.php') || 
            window.location.pathname.endsWith('/')) {
            return 'api/generate-art.php';
        }
        return '../api/generate-art.php';
    }
    
    init() {
        console.log('ArtGenerator initialized. API URL:', this.apiUrl);
        
        document.querySelectorAll('.style-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.style-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                this.selectedStyle = btn.dataset.style;
            });
        });
        
        const randomPromptBtn = document.getElementById('random-prompt');
        if (randomPromptBtn) {
            randomPromptBtn.addEventListener('click', () => this.setRandomPrompt());
        }
        
        const submitBtn = document.getElementById('submit-prompt');
        if (submitBtn) {
            submitBtn.addEventListener('click', () => this.generateArt());
        }
        
        const firstStyle = document.querySelector('.style-btn');
        if (firstStyle) {
            firstStyle.classList.add('active');
        }

    }

    loadInspiration() {
        const saved = localStorage.getItem('ai_inspiration');
        if (saved) {
            try {
                const inspiration = JSON.parse(saved);
                const promptInput = document.getElementById('art-prompt');
                const styleButtons = document.querySelectorAll('.style-btn');
                
                console.log('Loading inspiration:', inspiration);
                
                if (promptInput && inspiration.prompt) {
                    promptInput.value = inspiration.prompt;
                    promptInput.focus();
                    
                    // Pokaz małą podpowiedź
                    this.showAlert('🎨 Inspiration from showcase was succesfully added to prompt!', 'success');
                }
                
                if (inspiration.style && styleButtons.length > 0) {
                    // Znajdź i aktywuj odpowiedni styl
                    let found = false;
                    styleButtons.forEach(btn => {
                        if (btn.dataset.style === inspiration.style.toLowerCase()) {
                            btn.click();
                            found = true;
                        }
                    });
                    
                    if (!found) {
                        console.log('Style not found:', inspiration.style);
                    }
                }
                
                // Wyczyść po użyciu (opcjonalnie)
                setTimeout(() => {
                    localStorage.removeItem('ai_inspiration');
                }, 5000);
                
            } catch(e) {
                console.error('Error loading inspiration:', e);
                localStorage.removeItem('ai_inspiration');
            }
        }
    }
    
    setRandomPrompt() {
        const prompts = [
            "cosmic whale swimming through a nebula, starry background, digital art",
            "mechanical phoenix rising over ancient ruins, steampunk, dramatic lighting",
            "forest of bioluminescent mushrooms in art nouveau style, magical atmosphere",
            "cyberpunk city at night, neon signs, rain, film noir style",
            "portrait of an algorithm as a Greek god, golden light, renaissance",
            "underwater city with glass domes, lit by jellyfish, fantasy",
            "abstract geometric composition, pastel colors, minimalism",
            "blooming tree on the surface of Mars, two suns, surrealism"
        ];
        
        const promptInput = document.getElementById('art-prompt');
        if (promptInput) {
            const randomPrompt = prompts[Math.floor(Math.random() * prompts.length)];
            promptInput.value = randomPrompt;
            promptInput.focus();
        }
    }
    
    async generateArt() {
        const promptInput = document.getElementById('art-prompt');
        const prompt = promptInput.value.trim();
        
        if (!prompt) {
            this.showAlert('⚠️ Add the description!', 'warning');
            return;
        }
        
        if (prompt.length < 5) {
            this.showAlert('⚠️ Description length should be at least 5 characters.', 'warning');
            return;
        }
        
        const submitBtn = document.getElementById('submit-prompt');
        const resultContainer = document.getElementById('generation-result');
        
        // UI feedback
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating in progress...';
        
        // Show loading with progress bar
        resultContainer.innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-robot fa-spin" style="font-size: 3rem; color: var(--primary); margin-bottom: 1.5rem;"></i>
                <h3>AI is creating your art<span class="loading-dots"><span>.</span><span>.</span><span>.</span></span></h3>
                <p class="prompt-preview">"${prompt.substring(0, 70)}${prompt.length > 70 ? '...' : ''}"</p>
                <p><small>This action will take 30-60 seconds</small></p>
                
                <div class="progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                    <div class="progress-text" id="progress-text">Start generating...</div>
                </div>
                
                <div class="generation-stats" style="margin-top: 1.5rem; font-size: 0.9rem; color: var(--gray);">
                    <p><i class="fas fa-microchip"></i> Model: Stable Diffusion XL</p>
                    <p><i class="fas fa-palette"></i> Style: ${this.selectedStyle}</p>
                </div>
            </div>
        `;
        
        // Start progress animation
        this.startProgressAnimation();
        
        try {
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    prompt: prompt,
                    style: this.selectedStyle
                })
            });
            
            // Stop progress animation
            this.stopProgressAnimation();
            
            const responseText = await response.text();
            let result;
            
            try {
                result = JSON.parse(responseText);
            } catch (jsonError) {
                console.error('JSON parse error:', jsonError);
                throw new Error('Invalid server response.');
            }
            
            if (result.success) {
                // Show success with image
                resultContainer.innerHTML = `
                    <div class="generation-success">
                        <h3><i class="fas fa-check-circle" style="color: #10b981;"></i> ${result.message}</h3>
                        
                        <div class="generated-image">
                            <img src="${result.image_url}?t=${Date.now()}" 
                                 alt="${result.prompt}"
                                 class="generated-art"
                                 onload="this.classList.add('loaded')">
                            <div class="image-info">
                                <p><strong>Prompt:</strong> <span>${result.prompt}</span></p>
                                <p><strong>Style:</strong> <span>${result.style}</span></p>
                                <p><strong>Time to generate:</strong> <span>${result.generation_time}ms</span></p>
                                <p><strong>Art ID:</strong> <span>${result.generation_id}</span></p>
                            </div>
                        </div>
                        
                        ${result.limits ? `
                        <div class="limits-info" style="margin: 1.5rem 0; padding: 1rem; background: rgba(99, 102, 241, 0.1); border-radius: 12px; border-left: 4px solid var(--primary);">
                            <h4 style="margin-bottom: 0.5rem;"><i class="fas fa-chart-bar"></i> Your limits</h4>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span>Used today:</span>
                                <span style="font-weight: bold;">${result.limits.used_today}/${result.limits.daily_limit}</span>
                            </div>
                            <div style="height: 8px; background: rgba(255, 255, 255, 0.1); border-radius: 4px; margin: 0.5rem 0; overflow: hidden;">
                                <div style="height: 100%; width: ${(result.limits.used_today / result.limits.daily_limit) * 100}%; background: var(--gradient);"></div>
                            </div>
                            <p style="text-align: center; margin-top: 0.5rem; font-size: 0.9rem;">
                                Today left: <strong style="color: ${result.limits.remaining > 0 ? '#10b981' : '#ef4444'}">${result.limits.remaining}</strong> images
                            </p>
                        </div>
                        ` : ''}
                        
                        <div class="success-actions">
    <button class="btn btn-secondary" onclick="artGenerator.refreshPage()">
        <i class="fas fa-redo"></i> Generate another one
    </button>
    <button class="btn btn-primary" onclick="openArtModal('${result.database_id}')">
    <i class="fas fa-external-link-alt"></i> Show in showcase
</button>
    <button class="btn btn-outline" onclick="artGenerator.shareArt('${result.image_url}', '${result.prompt.replace(/'/g, "\\'")}')">
        <i class="fas fa-share-alt"></i> Share
    </button>
</div>
                        
                        <p style="margin-top: 1.5rem; text-align: center; font-size: 0.9rem; color: var(--gray);">
                            <i class="fas fa-info-circle"></i> Art was saved in Showcase and is now publicly available for other users.
                        </p>
                    </div>
                `;
                
                // Auto-refresh recent arts section after 3 seconds
                /* setTimeout(() => {
                    this.refreshRecentArts();
                }, 3000); */
                
            } else {
                this.showAlert('❌ ' + (result.error || 'Unknown error.'), 'error');
                resultContainer.innerHTML = `
                    <div class="result-placeholder">
                        <i class="fas fa-robot"></i>
                        <p>Your art will appear here.</p>
                    </div>
                `;
            }
            
        } catch (error) {
            this.stopProgressAnimation();
            console.error('Generation error:', error);
            this.showAlert('❌ Błąd: ' + error.message, 'error');
            
            resultContainer.innerHTML = `
                <div class="result-placeholder">
                    <i class="fas fa-exclamation-triangle" style="color: #ef4444;"></i>
                    <p>There was an error with your request.</p>
                    <p style="color: var(--gray); font-size: 0.9rem; margin-top: 10px;">
                        Please wait a few seconds and try again.
                    </p>
                </div>
            `;
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-magic"></i> Generare now';
        }
    }
    
    startProgressAnimation() {
        let progress = 0;
        const progressFill = document.getElementById('progress-fill');
        const progressText = document.getElementById('progress-text');
        
        if (!progressFill || !progressText) return;
        
        this.progressInterval = setInterval(() => {
            if (progress >= 95) {
                progressText.textContent = 'Polishing details...';
                return;
            }
            
            progress += Math.random() * 3 + 1; // 1-4% per interval
            progress = Math.min(95, progress);
            
            progressFill.style.width = progress + '%';
            
            // Update text based on progress
            if (progress < 30) {
                progressText.textContent = 'Preparing your prompt...';
            } else if (progress < 60) {
                progressText.textContent = 'Generating in progress...';
            } else {
                progressText.textContent = 'Computing results...';
            }
        }, 500);
    }
    
    stopProgressAnimation() {
        if (this.progressInterval) {
            clearInterval(this.progressInterval);
            this.progressInterval = null;
        }
        
        const progressFill = document.getElementById('progress-fill');
        const progressText = document.getElementById('progress-text');
        
        if (progressFill) {
            progressFill.style.width = '100%';
        }
        if (progressText) {
            progressText.textContent = 'Done!';
        }
    }
    
    refreshRecentArts() {
        // Simple AJAX to refresh only the recent arts section
        fetch('?partial=recent-arts', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.text())
        .then(html => {
            const recentSection = document.querySelector('.recent-arts .art-grid-expanded');
            if (recentSection) {
                recentSection.innerHTML = html;
                // Re-initialize like buttons for new content
                if (window.likeManager) {
                    window.likeManager.updateAllLikeStates();
                }
            }
        })
        .catch(err => console.log('Auto-refresh skipped:', err));
    }
    
    refreshPage() {
        // Simple page refresh
        location.reload();
    }
    
    shareArt(imageUrl, prompt) {
        const shareUrl = window.location.origin + '/' + imageUrl;
        const text = `Check out my AI-generated art: "${prompt}"`;
        
        if (navigator.share) {
            navigator.share({
                title: 'My AI Art',
                text: text,
                url: shareUrl
            });
        } else {
            // Fallback: copy to clipboard
            navigator.clipboard.writeText(`${text}\n${shareUrl}`)
                .then(() => this.showAlert('✅ Link copied to clipboard!', 'success'))
                .catch(() => this.showAlert('❌ There was an error with copying that.', 'error'));
        }
    }
    
    showAlert(message, type = 'info') {
        const existingAlert = document.querySelector('.alert-message');
        if (existingAlert) existingAlert.remove();
        
        const alert = document.createElement('div');
        alert.className = `alert-message alert-${type}`;
        alert.innerHTML = `
            <span>${message}</span>
            <button onclick="this.parentElement.remove()">&times;</button>
        `;
        
        document.querySelector('.generator').prepend(alert);
        
        setTimeout(() => {
            if (alert.parentElement) alert.remove();
        }, 5000);
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    window.artGenerator = new ArtGenerator();
});
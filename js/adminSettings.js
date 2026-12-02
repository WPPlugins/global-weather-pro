/**
 * Verse of the Day Widget for WP - Admin Settings JavaScript
 * Handles shortcode copying and searchable language dropdown
 */

/**
 * Copies text to clipboard using modern Clipboard API with fallback
 * @param {string} text - Text to copy
 * @returns {Promise<boolean>} - Success status
 */
async function copyToClipboard(text) {
  // Try modern Clipboard API first
  if (navigator.clipboard && window.isSecureContext) {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch (err) {
      console.warn('Clipboard API failed, trying fallback:', err);
    }
  }
  
  // Fallback for older browsers or non-secure contexts
  const textArea = document.createElement('textarea');
  textArea.value = text;
  textArea.style.position = 'fixed';
  textArea.style.left = '-999999px';
  textArea.style.top = '-999999px';
  document.body.appendChild(textArea);
  textArea.focus();
  textArea.select();
  
  try {
    document.execCommand('copy');
    textArea.remove();
    return true;
  } catch (err) {
    console.error('Fallback copy failed:', err);
    textArea.remove();
    return false;
  }
}

/**
 * Shows a toast notification instead of alert()
 * @param {string} message - Message to display
 * @param {string} type - 'success' or 'error'
 */
function showToast(message, type = 'success') {
  // Remove existing toast if any
  const existingToast = document.querySelector('.votd-toast');
  if (existingToast) {
    existingToast.remove();
  }
  
  const toast = document.createElement('div');
  toast.className = `votd-toast votd-toast-${type}`;
  toast.innerHTML = `
    <span class="votd-toast-icon">${type === 'success' ? '✓' : '✕'}</span>
    <span class="votd-toast-message">${message}</span>
  `;
  
  document.body.appendChild(toast);
  
  // Trigger animation
  requestAnimationFrame(() => {
    toast.classList.add('votd-toast-visible');
  });
  
  // Remove after delay
  setTimeout(() => {
    toast.classList.remove('votd-toast-visible');
    setTimeout(() => toast.remove(), 300);
  }, 2500);
}

/**
 * Handles shortcode copy button click
 * @param {Event} e - Click event
 * @param {string} inputId - ID of the input element containing the shortcode
 */
async function handleShortcodeCopy(e, inputId) {
  e.preventDefault();
  const input = document.querySelector(`#${inputId}`);
  if (!input) return;
  
  const success = await copyToClipboard(input.value);
  if (success) {
    showToast(`Shortcode copied: ${input.value}`, 'success');
  } else {
    showToast('Failed to copy shortcode', 'error');
  }
}

/**
 * Searchable Select Dropdown Class
 * Replaces native select with a searchable, keyboard-accessible dropdown
 */
class SearchableSelect {
  constructor(container, hiddenSelect, languages) {
    this.container = container;
    this.hiddenSelect = hiddenSelect;
    this.languages = languages;
    this.isOpen = false;
    this.highlightedIndex = -1;
    this.filteredOptions = Object.entries(languages);
    
    this.trigger = container.querySelector('.votd-select-trigger');
    this.valueDisplay = container.querySelector('.votd-select-value');
    this.dropdown = container.querySelector('.votd-select-dropdown');
    this.searchInput = container.querySelector('.votd-select-search');
    this.optionsList = container.querySelector('.votd-select-options');
    this.noResults = container.querySelector('.votd-select-no-results');
    
    this.init();
  }
  
  init() {
    this.renderOptions();
    this.bindEvents();
    this.updateDisplay();
  }
  
  renderOptions(filter = '') {
    const filterLower = filter.toLowerCase();
    this.filteredOptions = Object.entries(this.languages).filter(([code, name]) => 
      name.toLowerCase().includes(filterLower) || code.toLowerCase().includes(filterLower)
    );
    
    if (this.filteredOptions.length === 0) {
      this.optionsList.innerHTML = '';
      this.noResults.style.display = 'block';
      return;
    }
    
    this.noResults.style.display = 'none';
    const currentValue = this.hiddenSelect.value;
    
    this.optionsList.innerHTML = this.filteredOptions.map(([code, name], index) => `
      <li class="votd-select-option ${code === currentValue ? 'votd-option-selected' : ''}" 
          data-value="${code}" 
          data-index="${index}"
          role="option"
          aria-selected="${code === currentValue}">
        <span class="votd-option-name">${this.highlightMatch(name, filter)}</span>
        <span class="votd-option-code">${code}</span>
        ${code === currentValue ? '<span class="votd-option-check">✓</span>' : ''}
      </li>
    `).join('');
    
    this.highlightedIndex = -1;
  }
  
  highlightMatch(text, filter) {
    if (!filter) return text;
    const regex = new RegExp(`(${filter.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    return text.replace(regex, '<mark>$1</mark>');
  }
  
  bindEvents() {
    // Trigger click
    this.trigger.addEventListener('click', () => this.toggle());
    
    // Keyboard navigation on trigger
    this.trigger.addEventListener('keydown', (e) => this.handleTriggerKeydown(e));
    
    // Search input
    this.searchInput.addEventListener('input', (e) => {
      this.renderOptions(e.target.value);
    });
    
    this.searchInput.addEventListener('keydown', (e) => this.handleSearchKeydown(e));
    
    // Option selection
    this.optionsList.addEventListener('click', (e) => {
      const option = e.target.closest('.votd-select-option');
      if (option) {
        this.selectOption(option.dataset.value);
      }
    });
    
    // Close on outside click
    document.addEventListener('click', (e) => {
      if (!this.container.contains(e.target) && this.isOpen) {
        this.close();
      }
    });
    
    // Close on escape
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && this.isOpen) {
        this.close();
        this.trigger.focus();
      }
    });
  }
  
  handleTriggerKeydown(e) {
    switch (e.key) {
      case 'Enter':
      case ' ':
      case 'ArrowDown':
        e.preventDefault();
        this.open();
        break;
      case 'ArrowUp':
        e.preventDefault();
        this.open();
        this.highlightedIndex = this.filteredOptions.length - 1;
        this.updateHighlight();
        break;
    }
  }
  
  handleSearchKeydown(e) {
    switch (e.key) {
      case 'ArrowDown':
        e.preventDefault();
        this.highlightedIndex = Math.min(this.highlightedIndex + 1, this.filteredOptions.length - 1);
        this.updateHighlight();
        break;
      case 'ArrowUp':
        e.preventDefault();
        this.highlightedIndex = Math.max(this.highlightedIndex - 1, 0);
        this.updateHighlight();
        break;
      case 'Enter':
        e.preventDefault();
        if (this.highlightedIndex >= 0 && this.filteredOptions[this.highlightedIndex]) {
          this.selectOption(this.filteredOptions[this.highlightedIndex][0]);
        }
        break;
      case 'Tab':
        this.close();
        break;
    }
  }
  
  updateHighlight() {
    const options = this.optionsList.querySelectorAll('.votd-select-option');
    options.forEach((opt, i) => {
      opt.classList.toggle('votd-option-highlighted', i === this.highlightedIndex);
      if (i === this.highlightedIndex) {
        opt.scrollIntoView({ block: 'nearest' });
      }
    });
  }
  
  toggle() {
    if (this.isOpen) {
      this.close();
    } else {
      this.open();
    }
  }
  
  open() {
    this.isOpen = true;
    this.container.classList.add('votd-select-open');
    this.trigger.setAttribute('aria-expanded', 'true');
    this.searchInput.value = '';
    this.renderOptions();
    
    // Focus search input after a brief delay for animation
    requestAnimationFrame(() => {
      this.searchInput.focus();
    });
    
    // Scroll to selected option
    const selectedOption = this.optionsList.querySelector('.votd-option-selected');
    if (selectedOption) {
      requestAnimationFrame(() => {
        selectedOption.scrollIntoView({ block: 'center' });
      });
    }
  }
  
  close() {
    this.isOpen = false;
    this.container.classList.remove('votd-select-open');
    this.trigger.setAttribute('aria-expanded', 'false');
    this.highlightedIndex = -1;
  }
  
  selectOption(value) {
    this.hiddenSelect.value = value;
    this.container.dataset.value = value;
    this.updateDisplay();
    this.close();
    this.trigger.focus();
    
    // Dispatch change event on hidden select for any listeners
    this.hiddenSelect.dispatchEvent(new Event('change', { bubbles: true }));
  }
  
  updateDisplay() {
    const value = this.hiddenSelect.value;
    const name = this.languages[value] || 'Select a language';
    this.valueDisplay.textContent = name;
  }
}

/**
 * Initialize searchable language dropdown
 */
function initSearchableLanguageDropdown() {
  const container = document.getElementById('votd-language-dropdown');
  const hiddenSelect = document.getElementById('votd_language');
  
  if (!container || !hiddenSelect || typeof votdvars === 'undefined' || !votdvars.languages) {
    return;
  }
  
  new SearchableSelect(container, hiddenSelect, votdvars.languages);
}

/**
 * Attach event listeners to shortcode copy buttons
 */
function attachEventListeners() {
  const shortcodeSidebarCopyBtn = document.querySelector('#votd-copy-sidebar-btn');
  if (shortcodeSidebarCopyBtn) {
    shortcodeSidebarCopyBtn.addEventListener('click', (e) => {
      handleShortcodeCopy(e, 'votd-shortcode-sidebar');
    });
  }
  
  const shortcodeHeaderCopyBtn = document.querySelector('#votd-copy-header-btn');
  if (shortcodeHeaderCopyBtn) {
    shortcodeHeaderCopyBtn.addEventListener('click', (e) => {
      handleShortcodeCopy(e, 'votd-shortcode-header');
    });
  }
  
  const shortcodeLegacyBtn = document.querySelector('#votd-copy-alias-btn');
  if (shortcodeLegacyBtn) {
    shortcodeLegacyBtn.addEventListener('click', (e) => {
      handleShortcodeCopy(e, 'votd-shortcode-alias');
    });
  }
}

/**
 * Initialize all admin functionality
 */
document.addEventListener('DOMContentLoaded', () => {
  attachEventListeners();
  initSearchableLanguageDropdown();
});

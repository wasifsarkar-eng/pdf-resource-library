(() => {
  const state = {
    activeModal: null,
    returnFocus: null,
  };

  const focusableSelector = 'a[href], button:not([disabled]), textarea, input, select';

  function openDownloadWindow() {
    const downloadWindow = window.open('about:blank', '_blank');
    if (downloadWindow) {
      downloadWindow.opener = null;
    }
    return downloadWindow;
  }

  function startDownload(downloadWindow, url) {
    if (downloadWindow) {
      downloadWindow.location.href = url;
      return;
    }
    window.location.assign(url);
  }

  function setRememberedFlag(days) {
    const expires = Date.now() + days * 24 * 60 * 60 * 1000;
    localStorage.setItem('pdfr_known_visitor', JSON.stringify({ expires }));
  }

  function hasRememberedFlag() {
    try {
      const value = JSON.parse(localStorage.getItem('pdfr_known_visitor') || 'null');
      return !!(value && value.expires && value.expires > Date.now());
    } catch (error) {
      return false;
    }
  }

  function updateDownloadAction(form) {
    const email = form.querySelector('input[name="email"]');
    const action = form.querySelector('.pdfr-download-action');
    const hasEmail = email.value.trim().length > 0;
    action.textContent = hasEmail ? action.dataset.submitLabel : action.dataset.skipLabel;
    action.dataset.mode = hasEmail ? 'submit' : 'skip';
  }

  function openModal(modal, trigger, cardData) {
    state.activeModal = modal;
    state.returnFocus = trigger;
    modal.hidden = false;
    modal.setAttribute('aria-hidden', 'false');
    modal.querySelector('input[name="resource_id"]').value = cardData.resourceId;
    modal.querySelector('.pdfr-modal-resource').textContent = cardData.title;
	modal.querySelector('.pdfr-modal-resource-description').textContent = cardData.description;
    modal.querySelector('.pdfr-modal-message').textContent = '';

    const thumbWrap = modal.querySelector('.pdfr-modal-thumb');
    const thumb = thumbWrap.querySelector('img');
    if (cardData.thumbnail) {
      thumb.src = cardData.thumbnail;
      thumb.alt = cardData.title;
      thumbWrap.hidden = false;
    } else {
      thumb.src = '';
      thumb.alt = '';
      thumbWrap.hidden = true;
    }

    const emailField = modal.querySelector('input[name="email"]');
    emailField.value = '';
    emailField.required = false;
    emailField.closest('.pdfr-field').hidden = false;
    updateDownloadAction(modal.querySelector('.pdfr-modal-form'));

    const focusable = modal.querySelectorAll(focusableSelector);
    if (focusable.length) {
      focusable[0].focus();
    }
  }

  function closeModal(modal) {
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
    if (state.returnFocus) {
      state.returnFocus.focus();
    }
    state.activeModal = null;
  }

  function trapFocus(event) {
    if (!state.activeModal || event.key !== 'Tab') {
      return;
    }
    const focusable = Array.from(state.activeModal.querySelectorAll(focusableSelector));
    if (!focusable.length) {
      return;
    }
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }

  async function postAction(action, payload) {
    const body = new URLSearchParams({
      action,
      nonce: pdfrFrontend.nonce,
      ...payload,
    });

    const response = await fetch(pdfrFrontend.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body,
    });

    return response.json();
  }

  async function handlePagination(library, page) {
    const wrap = library.querySelector('.pdfr-grid-wrap');
    const liveRegion = library.querySelector('.pdfr-live-region');
    const query = library.dataset.query;
    const category = library.querySelector('.pdfr-filter-category')?.value || '';
    const orderby = library.querySelector('.pdfr-filter-orderby')?.value || 'date';

    library.querySelectorAll('.pdfr-page-trigger').forEach((button) => {
      button.disabled = true;
    });

    wrap.classList.add('is-loading');
    liveRegion.textContent = pdfrFrontend.labels.loading;

    try {
      const result = await postAction('pdfr_paginate_resources', {
        instance_id: library.dataset.instanceId,
        page,
        query,
        category,
        orderby,
      });

      if (!result.success) {
        throw new Error(result.data?.message || pdfrFrontend.labels.error);
      }

      const parser = new DOMParser();
      const doc = parser.parseFromString(result.data.html, 'text/html');
      const replacement = doc.querySelector(`#${library.id}`);
      if (replacement) {
        library.replaceWith(replacement);
        replacement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        history.replaceState({}, '', `${window.location.pathname}${window.location.search}`);
      }
    } catch (error) {
      liveRegion.textContent = error.message;
    }
  }

  document.addEventListener('click', (event) => {
    const trigger = event.target.closest('.pdfr-card-trigger');
    if (trigger) {
	  event.preventDefault();
      const library = trigger.closest('.pdfr-library');
      const modal = library.querySelector('.pdfr-modal');
      const resourceId = trigger.dataset.resourceId;

      if (pdfrFrontend.settings.rememberEmail && hasRememberedFlag() && pdfrFrontend.settings.visitorBehavior === 'direct_download') {
        const windowRef = openDownloadWindow();
        postAction('pdfr_skip_download', {
          resource_id: resourceId,
          source_page: window.location.href,
        }).then((result) => {
          if (result.success) {
            startDownload(windowRef, result.data.pdfUrl);
          } else if (windowRef) {
            windowRef.close();
          }
        });
        return;
      }

      openModal(modal, trigger, {
        resourceId,
        title: trigger.dataset.title,
		description: trigger.dataset.description,
        thumbnail: trigger.dataset.thumbnail,
      });
      return;
    }

    const pageButton = event.target.closest('.pdfr-page-trigger');
    if (pageButton) {
      handlePagination(pageButton.closest('.pdfr-library'), pageButton.dataset.page);
      return;
    }

    const closeButton = event.target.closest('.pdfr-modal-close');
    if (closeButton) {
      closeModal(closeButton.closest('.pdfr-modal'));
      return;
    }

    const overlay = event.target.closest('.pdfr-modal-overlay');
    if (overlay && pdfrFrontend.settings.overlayClose) {
      closeModal(overlay.closest('.pdfr-modal'));
      return;
    }

  });

  document.addEventListener('submit', (event) => {
    const form = event.target.closest('.pdfr-modal-form');
    if (!form) {
      return;
    }
    event.preventDefault();

    const emailField = form.querySelector('input[name="email"]');
    const email = emailField.value.trim();
    const actionButton = form.querySelector('.pdfr-download-action');
    const modal = form.closest('.pdfr-modal');

    if (email && !emailField.validity.valid) {
      modal.querySelector('.pdfr-modal-message').textContent = 'Please enter a valid email address.';
      emailField.focus();
      return;
    }

    const tempWindow = openDownloadWindow();
    actionButton.disabled = true;

    if (!email) {
      postAction('pdfr_skip_download', {
        resource_id: form.resource_id.value,
        source_page: window.location.href,
      }).then((result) => {
        if (result.success) {
          closeModal(modal);
          startDownload(tempWindow, result.data.pdfUrl);
        } else {
          if (tempWindow) tempWindow.close();
          modal.querySelector('.pdfr-modal-message').textContent = result.data?.message || pdfrFrontend.labels.error;
        }
      }).finally(() => {
        actionButton.disabled = false;
      });
      return;
    }

    postAction('pdfr_submit_download', {
      resource_id: form.resource_id.value,
      email,
      source_page: window.location.href,
	  source_post_id: form.source_post_id.value,
      company: form.company.value,
    }).then((result) => {
      if (result.success) {
        if (result.data.rememberVisitor) {
          setRememberedFlag(pdfrFrontend.settings.cookieDays);
        }
        closeModal(modal);
		startDownload(tempWindow, result.data.pdfUrl);
      } else {
        if (tempWindow) tempWindow.close();
        modal.querySelector('.pdfr-modal-message').textContent = result.data?.message || pdfrFrontend.labels.error;
      }
    }).finally(() => {
      actionButton.disabled = false;
    });
  });

  document.addEventListener('input', (event) => {
    const emailField = event.target.closest('.pdfr-modal-form input[name="email"]');
    if (emailField) {
      updateDownloadAction(emailField.closest('.pdfr-modal-form'));
    }
  });

  document.addEventListener('change', (event) => {
    const category = event.target.closest('.pdfr-filter-category');
    const orderby = event.target.closest('.pdfr-filter-orderby');
    if (category || orderby) {
      handlePagination(event.target.closest('.pdfr-library'), 1);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && state.activeModal) {
      closeModal(state.activeModal);
    }
    trapFocus(event);
  });
})();

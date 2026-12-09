/**
 * -------------------------------------------------------------------------
 * GLPI Private Mail plugin
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 Rennan Brito
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * -------------------------------------------------------------------------
 */

(function () {
   'use strict';

   /**
    * Ask for confirmation before submitting the private email form and
    * prevent accidental double submissions.
    *
    * The listener is attached to the document because the ticket tab is
    * loaded through AJAX and its DOM is replaced on every tab refresh.
    */
   document.addEventListener('submit', function (event) {
      const form = event.target;

      if (!(form instanceof HTMLFormElement) || !form.matches('[data-privatemail-form]')) {
         return;
      }

      if (form.dataset.privatemailConfirmed === '1') {
         const submit = form.querySelector('[data-privatemail-submit]');
         if (submit instanceof HTMLButtonElement) {
            submit.disabled = true;
            submit.classList.add('disabled');
         }
         return;
      }

      const message = form.dataset.confirmMessage || '';
      if (message !== '' && !window.confirm(message)) {
         event.preventDefault();
         return;
      }

      form.dataset.privatemailConfirmed = '1';

      const submit = form.querySelector('[data-privatemail-submit]');
      if (submit instanceof HTMLButtonElement) {
         submit.disabled = true;
         submit.classList.add('disabled');
      }
   });
})();

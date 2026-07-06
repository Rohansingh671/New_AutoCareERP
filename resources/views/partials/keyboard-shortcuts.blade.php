<script>
(function() {
    if (window.autocareKeyboardShortcutsLoaded) {
        return;
    }
    window.autocareKeyboardShortcutsLoaded = true;

    @php
        $shortcutUser = auth()->user();
        $shortcutIsEmployee = (bool) ($shortcutUser?->employee_id);
        $shortcutRoutes = [
            'dashboard' => $shortcutUser ? route($shortcutIsEmployee ? 'employee-portal.dashboard' : 'dashboard') : url('/'),
            'search' => $shortcutUser ? route('search') : null,
            'settings' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasPermission('settings.view') ? route('settings.index') : ($shortcutUser && $shortcutIsEmployee ? route('employee-portal.profile') : null),
            'reports' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasPermission('reports.view') ? route('reports.index') : null,
            'billsCreate' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasPermission('bills.create') ? route('bills.create') : null,
            'billsIndex' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasPermission('bills.view') ? route('bills.index') : null,
            'purchasesCreate' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasPermission('purchases.create') ? route('purchases.create') : null,
            'journalsCreate' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasAnyPermission(['accounting.view', 'accounting.manage']) ? route('journals.create') : null,
            'paymentVouchersCreate' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasAnyPermission(['accounting.view', 'accounting.manage']) ? route('payment-vouchers.create') : null,
            'receiptVouchersCreate' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasAnyPermission(['accounting.view', 'accounting.manage']) ? route('receipt-vouchers.create') : null,
            'ledgerVouchersIndex' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasAnyPermission(['accounting.view', 'accounting.manage']) ? route('ledger-vouchers.index') : null,
            'accountsIndex' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasAnyPermission(['accounting.view', 'accounting.manage']) ? route('accounts.index') : null,
            'sms' => $shortcutUser && ! $shortcutIsEmployee && $shortcutUser->hasPermission('sms.view') ? route('sms.index') : null,
        ];
        $shortcutRouteMeta = [
            'dashboard' => [__('messages.dashboard'), 'fa-th-large'],
            'settings' => [__('messages.settings'), 'fa-cog'],
            'reports' => [__('messages.reports'), 'fa-chart-bar'],
            'billsCreate' => [__('messages.create_bill'), 'fa-file-invoice'],
            'billsIndex' => [__('messages.find_bills'), 'fa-list'],
            'purchasesCreate' => [__('messages.purchases'), 'fa-shopping-cart'],
            'journalsCreate' => [__('messages.journal_entries'), 'fa-book'],
            'paymentVouchersCreate' => [__('messages.payment_vouchers'), 'fa-money-bill-wave'],
            'receiptVouchersCreate' => [__('messages.receipt_vouchers'), 'fa-receipt'],
            'ledgerVouchersIndex' => [__('messages.ledger_vouchers'), 'fa-file-invoice'],
            'accountsIndex' => [__('messages.chart_of_accounts'), 'fa-sitemap'],
            'sms' => [__('messages.sms_messages'), 'fa-sms'],
        ];
        $shortcutDefaultRouteMeta = [__('messages.tab'), 'fa-file'];
    @endphp
    const routes = @json($shortcutRoutes);
    const routeMeta = @json($shortcutRouteMeta);
    const defaultRouteMeta = @json($shortcutDefaultRouteMeta);

    function isEditableTarget(target) {
        if (!target) {
            return false;
        }

        const tagName = target.tagName ? target.tagName.toLowerCase() : '';
        return target.isContentEditable || ['input', 'textarea', 'select'].includes(tagName);
    }

    function isVisible(element) {
        if (!element) {
            return false;
        }

        const style = window.getComputedStyle(element);
        const rect = element.getBoundingClientRect();
        return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
    }

    function clickFirst(selectors) {
        for (const selector of selectors) {
            let element = null;
            try {
                element = Array.from(document.querySelectorAll(selector)).find(isVisible);
            } catch (e) {
                continue;
            }

            if (element) {
                element.click();
                return true;
            }
        }

        return false;
    }

    function submitPrimaryForm() {
        const activeForm = document.activeElement && document.activeElement.closest('form');
        const activeFormMethod = activeForm ? (activeForm.getAttribute('method') || 'GET').toUpperCase() : 'GET';
        const form = activeFormMethod !== 'GET' ? activeForm : Array.from(document.querySelectorAll('form')).find((candidate) => {
            const method = (candidate.getAttribute('method') || 'GET').toUpperCase();
            return method !== 'GET' && isVisible(candidate);
        });

        if (!form) {
            return clickFirst([
                'button[type="submit"]',
                'input[type="submit"]',
                '[data-shortcut="save"]'
            ]);
        }

        const submitter = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]')).find(isVisible);
        if (submitter) {
            submitter.click();
        } else if (form.requestSubmit) {
            form.requestSubmit();
        } else {
            form.submit();
        }

        return true;
    }

    function printOrPdf() {
        if (clickFirst([
            '[data-shortcut="print"]',
            'button[onclick*="print"]',
            'a[title*="PDF" i]',
            'a[href*="/pdf"]',
            'a[href*="pdf=1"]',
            'a[href*="export-pdf"]'
        ])) {
            return true;
        }

        window.print();
        return true;
    }

    function openRoute(name) {
        const url = routes[name];
        if (!url) {
            return false;
        }

        const [title, icon] = routeMeta[name] || defaultRouteMeta;
        if (typeof window.openTab === 'function') {
            window.openTab(url, title, icon);
        } else if (window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'openTab', url, title, icon }, window.location.origin);
        } else {
            window.location.href = url;
        }

        return true;
    }

    function focusSearch() {
        const input = Array.from(document.querySelectorAll('input[type="search"], input[placeholder*="Search" i], input[placeholder*="search" i], input[placeholder*="खोज" i]')).find(isVisible);
        if (input) {
            input.focus();
            input.select && input.select();
            return true;
        }

        if (window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'focusGlobalSearch' }, window.location.origin);
            return true;
        }

        return false;
    }

    function closeOrGoBack() {
        const active = document.activeElement;
        if (isEditableTarget(active)) {
            active.blur();
            return true;
        }

        if (clickFirst([
            '[data-shortcut="close"]',
            '[aria-label="Close" i]',
            'button[title="Close" i]',
            '.tab-item.active .tab-close',
            'a[href]:has(.fa-arrow-left)',
            'a[href]:has(.fa-chevron-left)'
        ])) {
            return true;
        }

        if (window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'shortcutEscape' }, window.location.origin);
            return true;
        }

        if (window.history.length > 1) {
            window.history.back();
            return true;
        }

        return openRoute('dashboard');
    }

    function openShortcutHelp() {
        let dialog = document.getElementById('av-shortcut-help');
        if (!dialog) {
            dialog = document.createElement('div');
            dialog.id = 'av-shortcut-help';
            dialog.className = 'fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 px-4';
            dialog.innerHTML = `
                <div class="w-full max-w-2xl rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Keyboard Shortcuts</h2>
                        <button type="button" data-shortcut-help-close class="rounded p-2 text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="grid gap-3 text-sm text-gray-700 dark:text-gray-200 sm:grid-cols-2">
                        <p><kbd>Ctrl</kbd> + <kbd>S</kbd> Save active form</p>
                        <p><kbd>Ctrl</kbd> + <kbd>P</kbd> Print or PDF</p>
                        <p><kbd>Esc</kbd> Close, blur, or go back</p>
                        <p><kbd>Alt</kbd> + <kbd>G</kbd> Search / Go To</p>
                        <p><kbd>F5</kbd> Payment voucher</p>
                        <p><kbd>F6</kbd> Receipt voucher</p>
                        <p><kbd>F7</kbd> Journal entry</p>
                        <p><kbd>F8</kbd> Sales bill</p>
                        <p><kbd>F9</kbd> Purchase entry</p>
                        <p><kbd>F10</kbd> Voucher list</p>
                        <p><kbd>F11</kbd> Settings</p>
                        <p><kbd>F12</kbd> Configuration</p>
                    </div>
                </div>
            `;
            document.body.appendChild(dialog);
            dialog.addEventListener('click', function(event) {
                if (event.target === dialog || event.target.closest('[data-shortcut-help-close]')) {
                    dialog.classList.add('hidden');
                    dialog.classList.remove('flex');
                }
            });
        }

        dialog.classList.remove('hidden');
        dialog.classList.add('flex');
    }

    function clickAction(action) {
        const selectors = {
            create: ['a[href*="/create"]', '[data-shortcut="create"]', 'a:has(.fa-plus)', 'button:has(.fa-plus)'],
            edit: ['a[href*="/edit"]', '[data-shortcut="edit"]', 'a:has(.fa-edit)', 'a:has(.fa-pencil)'],
            delete: ['[data-shortcut="delete"]', 'button[title="Delete" i]', 'button:has(.fa-trash)', 'form[method="POST"] button.text-red-500', 'form[method="POST"] button.text-red-600'],
            cancel: ['[data-shortcut="cancel"]', 'button[title*="Cancel" i]', 'button:has(.fa-ban)', 'a[href*="cancel"]'],
            export: ['[data-shortcut="export"]', 'a[href*="export"]', 'button:has(.fa-file-export)', 'button:has(.fa-file-excel)', 'a:has(.fa-file-excel)'],
        };

        return clickFirst(selectors[action] || []);
    }

    function handleShortcut(event) {
        const key = event.key;
        const lowerKey = key.toLowerCase();
        const ctrlOrMeta = event.ctrlKey || event.metaKey;
        let handled = false;

        if (ctrlOrMeta && lowerKey === 's') {
            handled = submitPrimaryForm();
        } else if (ctrlOrMeta && lowerKey === 'p') {
            handled = printOrPdf();
        } else if (key === 'Escape') {
            handled = closeOrGoBack();
        } else if ((ctrlOrMeta && lowerKey === 'k') || (event.altKey && lowerKey === 'g') || (event.ctrlKey && lowerKey === 'g')) {
            handled = focusSearch();
        } else if (event.ctrlKey && key === 'F1') {
            openShortcutHelp();
            handled = true;
        } else if (!isEditableTarget(event.target)) {
            if (ctrlOrMeta && lowerKey === 'a') {
                handled = submitPrimaryForm();
            } else if (ctrlOrMeta && lowerKey === 'e') {
                handled = clickAction('export');
            } else if (event.altKey && lowerKey === 'a') {
                handled = clickAction('create') || openRoute('billsCreate');
            } else if (event.altKey && lowerKey === 'c') {
                handled = clickAction('create');
            } else if (event.altKey && lowerKey === 'd') {
                handled = clickAction('delete');
            } else if (event.altKey && lowerKey === 'e') {
                handled = clickAction('export');
            } else if (event.altKey && lowerKey === 'k') {
                handled = openRoute('settings');
            } else if (event.altKey && lowerKey === 'm') {
                handled = openRoute('sms');
            } else if (event.altKey && lowerKey === 'p') {
                handled = printOrPdf();
            } else if (event.altKey && lowerKey === 'x') {
                handled = clickAction('cancel');
            } else if (key === 'F4' || key === 'F5') {
                handled = openRoute('paymentVouchersCreate');
            } else if (key === 'F6') {
                handled = openRoute('receiptVouchersCreate');
            } else if (key === 'F7') {
                handled = openRoute('journalsCreate');
            } else if (key === 'F8') {
                handled = openRoute('billsCreate');
            } else if (key === 'F9') {
                handled = openRoute('purchasesCreate');
            } else if (key === 'F10') {
                handled = openRoute('ledgerVouchersIndex');
            } else if (key === 'F11' || key === 'F12') {
                handled = openRoute('settings');
            }
        }

        if (handled) {
            event.preventDefault();
            event.stopPropagation();
        }
    }

    window.addEventListener('message', function(event) {
        if (event.origin !== window.location.origin) {
            return;
        }

        if (event.data && event.data.type === 'focusGlobalSearch') {
            focusSearch();
        }

        if (event.data && event.data.type === 'shortcutEscape') {
            closeOrGoBack();
        }
    });

    document.addEventListener('keydown', handleShortcut, true);
})();
</script>
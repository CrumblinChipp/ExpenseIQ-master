// Quick expense keypad. Everything (typing the amount, picking a category) happens in the
// browser; the only server call is save(), which validates again and records the expense.

document.addEventListener('alpine:init', () => {
    window.Alpine.data('quickExpense', () => ({
        open: false,
        amount: '', // kept as text so "12." and "0.50" can be typed naturally
        categoryId: null,
        context: null,
        walletId: null,
        busy: false,
        error: '',

        // ------------------------------------------------------------ data from Livewire

        get categories() {
            return this.$wire.categoryOptions || [];
        },

        get wallets() {
            return this.$wire.walletOptions || [];
        },

        get category() {
            return this.categories.find((c) => c.id === this.categoryId) || null;
        },

        // The "what for?" buttons of the picked category (none for categories without any).
        get contextOptions() {
            if (!this.category) return [];

            return (this.$wire.contexts || {})[this.category.name] || [];
        },

        // 1234.5 is shown as "1,234.5"
        get display() {
            const [whole, decimals] = (this.amount || '0').split('.');
            const formatted = Number(whole).toLocaleString('en-US');

            return decimals === undefined ? formatted : formatted + '.' + decimals;
        },

        get canSave() {
            return parseFloat(this.amount) > 0 && this.categoryId !== null && !this.busy;
        },

        // ------------------------------------------------------------ opening / closing

        openModal() {
            this.amount = '';
            this.categoryId = null;
            this.context = null;
            this.error = '';
            this.busy = false;

            // Remember the last wallet, unless it was deleted in the meantime.
            if (!this.wallets.some((w) => w.id === this.walletId)) {
                this.walletId = this.wallets.length ? this.wallets[0].id : null;
            }

            this.open = true;
        },

        close() {
            this.open = false;
        },

        // ------------------------------------------------------------ keypad

        press(key) {
            this.error = '';

            if (key === 'back') {
                this.amount = this.amount.slice(0, -1);
                return;
            }

            if (key === '.') {
                if (this.amount.includes('.')) return;
                this.amount = (this.amount || '0') + '.';
                return;
            }

            const [whole, decimals] = this.amount.split('.');

            if (decimals !== undefined && decimals.length >= 2) return; // centavos only
            if (decimals === undefined && whole.length >= 7) return; // up to 9,999,999

            this.amount = this.amount === '0' ? key : this.amount + key;
        },

        // Lets people type on a real keyboard while the keypad is open.
        onKey(e) {
            if (!this.open || e.metaKey || e.ctrlKey || e.altKey) return;

            if (/^[0-9]$/.test(e.key)) {
                e.preventDefault();
                this.press(e.key);
            } else if (e.key === '.' || e.key === ',') {
                e.preventDefault();
                this.press('.');
            } else if (e.key === 'Backspace') {
                e.preventDefault();
                this.press('back');
            } else if (e.key === 'Enter') {
                e.preventDefault();
                this.save();
            } else if (e.key === 'Escape') {
                this.close();
            }
        },

        // ------------------------------------------------------------ choosing

        pickCategory(category) {
            this.categoryId = category.id;
            this.context = null; // the old context belongs to the old category
            this.error = '';
        },

        pickContext(option) {
            this.context = this.context === option ? null : option; // tap again to unselect
        },

        // ------------------------------------------------------------ saving

        async save() {
            if (this.busy) return;

            if (!(parseFloat(this.amount) > 0)) {
                this.error = 'Enter an amount first.';
                return;
            }

            if (this.categoryId === null) {
                this.error = 'Pick a category.';
                return;
            }

            this.busy = true;
            this.error = '';

            try {
                const result = await this.$wire.save(
                    String(parseFloat(this.amount)), // "12." becomes "12"
                    this.categoryId,
                    this.context,
                    this.walletId
                );

                if (!result.ok) {
                    this.error = result.message;
                    return;
                }

                this.open = false;
            } catch (e) {
                console.error('Quick expense failed:', e);
                this.error = 'Could not save. Please try again.';
            } finally {
                this.busy = false;
            }
        },
    }));
});
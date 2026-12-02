// "Add money" keypad for a wallet. The keypad runs in the browser;
// the only server call is $wire.addMoney(), which validates again and records the deposit.
// (Alpine's $wire here is the Wallets Livewire component.)

document.addEventListener('alpine:init', () => {
    window.Alpine.data('addMoneyKeypad', (suggestions = []) => ({
        open: false,
        walletId: null,
        walletName: '',
        balance: 0, // the wallet's balance when the keypad was opened
        amount: '', // text, so "12." and "0.50" can be typed naturally
        source: '',
        suggestions,
        busy: false,
        error: '',

        // ------------------------------------------------------------ display

        // 1234.5 is shown as "1,234.5"
        get display() {
            const [whole, decimals] = (this.amount || '0').split('.');
            const formatted = Number(whole).toLocaleString('en-US');

            return decimals === undefined ? formatted : formatted + '.' + decimals;
        },

        get newBalance() {
            const total = this.balance + (parseFloat(this.amount) || 0);

            return total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        // ------------------------------------------------------------ opening / closing

        openModal(walletId, walletName, balance) {
            this.walletId = walletId;
            this.walletName = walletName;
            this.balance = Number(balance) || 0;
            this.amount = '';
            this.source = '';
            this.error = '';
            this.busy = false;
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

        // Real keyboard support. While the "Where is it from?" box has focus, digits are text, not keypad presses.
        onKey(e) {
            if (!this.open || e.metaKey || e.ctrlKey || e.altKey) return;

            if (e.target.matches('input, textarea, select')) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.save();
                } else if (e.key === 'Escape') {
                    this.close();
                }

                return;
            }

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

        // ------------------------------------------------------------ source

        pickSource(option) {
            this.source = this.source === option ? '' : option; // tap again to unselect
        },

        // ------------------------------------------------------------ saving

        async save() {
            if (this.busy) return;

            if (!(parseFloat(this.amount) > 0)) {
                this.error = 'Enter an amount first.';
                return;
            }

            this.busy = true;
            this.error = '';

            try {
                const result = await this.$wire.addMoney(
                    String(parseFloat(this.amount)), // "12." becomes "12"
                    this.walletId,
                    this.source.trim() || null
                );

                if (!result.ok) {
                    this.error = result.message;
                    return;
                }

                this.open = false;
            } catch (e) {
                console.error('Add money failed:', e);
                this.error = 'Could not save. Please try again.';
            } finally {
                this.busy = false;
            }
        },
    }));
});
import { reactive, computed } from 'vue';

const state = reactive({
    items: [], // Array of { product, quantity, notes, selectedOptions, id }
    customerName: '',
    tableId: null,
    tableNumber: '',
    qrToken: '',
    orderType: 'dine_in', // dine_in, takeaway
    paymentMethod: 'cash', // cash, xendit_qris
    heldCarts: [], // List of { id, customerName, items, orderType, tableId, tableNumber, time }
});

// Helper to check if two option selections are identical
const areOptionsEqual = (opts1, opts2) => {
    if (opts1.length !== opts2.length) return false;
    const ids1 = opts1.map(o => o.id).sort();
    const ids2 = opts2.map(o => o.id).sort();
    return ids1.every((val, index) => val === ids2[index]);
};

// Calculate single item price including options
const calculateItemPrice = (product, selectedOptions) => {
    const base = parseFloat(product.base_price || 0);
    const additional = selectedOptions.reduce((sum, opt) => sum + parseFloat(opt.additional_price || 0), 0);
    return base + additional;
};

// Computed property for cart total price
const totalPrice = computed(() => {
    return state.items.reduce((sum, item) => {
        const itemPrice = calculateItemPrice(item.product, item.selectedOptions);
        return sum + (itemPrice * item.quantity);
    }, 0);
});

// Computed property for total items count
const totalItemsCount = computed(() => {
    return state.items.reduce((sum, item) => sum + item.quantity, 0);
});

export const cartStore = {
    state,
    totalPrice,
    totalItemsCount,

    setTable(id, number, token) {
        state.tableId = id;
        state.tableNumber = number;
        state.qrToken = token;
    },

    addToCart(product, quantity = 1, selectedOptions = [], notes = '') {
        // Find if identical item (same product + same exact options) already exists in cart
        const existingItem = state.items.find(item => 
            item.product.id === product.id && 
            areOptionsEqual(item.selectedOptions, selectedOptions)
        );

        if (existingItem) {
            existingItem.quantity += quantity;
            if (notes) {
                existingItem.notes = existingItem.notes 
                    ? existingItem.notes + ', ' + notes 
                    : notes;
            }
        } else {
            state.items.push({
                id: 'item_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9),
                product,
                quantity,
                selectedOptions: [...selectedOptions],
                notes
            });
        }
    },

    removeFromCart(itemId) {
        state.items = state.items.filter(item => item.id !== itemId);
    },

    updateQuantity(itemId, quantity) {
        const item = state.items.find(item => item.id === itemId);
        if (item) {
            item.quantity = Math.max(1, parseInt(quantity) || 1);
        }
    },

    clearCart() {
        state.items = [];
        state.customerName = '';
        state.paymentMethod = 'cash';
    },

    // --- Cashier Cart Hold/Resume features ---
    holdCurrentCart(customerName) {
        if (state.items.length === 0) return false;

        const name = customerName || state.customerName || ('Order #' + (state.heldCarts.length + 1));
        
        state.heldCarts.push({
            id: 'hold_' + Date.now(),
            customerName: name,
            items: [...state.items],
            orderType: state.orderType,
            tableId: state.tableId,
            tableNumber: state.tableNumber,
            paymentMethod: state.paymentMethod,
            time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
        });

        this.clearCart();
        return true;
    },

    resumeCart(heldCartId) {
        const heldIndex = state.heldCarts.findIndex(h => h.id === heldCartId);
        if (heldIndex === -1) return false;

        const held = state.heldCarts[heldIndex];
        
        // Restore cart data
        state.items = held.items;
        state.customerName = held.customerName;
        state.orderType = held.orderType;
        state.tableId = held.tableId;
        state.tableNumber = held.tableNumber;
        state.paymentMethod = held.paymentMethod;

        // Remove from held list
        state.heldCarts.splice(heldIndex, 1);
        return true;
    },

    deleteHeldCart(heldCartId) {
        state.heldCarts = state.heldCarts.filter(h => h.id !== heldCartId);
    },

    calculateItemPrice
};

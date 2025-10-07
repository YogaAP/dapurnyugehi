/**
 * Dapur Nyugehi POS - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Inicializar componentes
    initAlerts();
    initModals();
    initSearchFilters();
    initQuantityControls();
    
    // Inicializar componentes específicos de página si existen
    if (document.querySelector('.pos-page')) {
        initPOS();
    }
    
    if (document.querySelector('.inventory-page')) {
        initInventory();
    }
    
    if (document.querySelector('.reports-page')) {
        initReports();
    }
});

/**
 * Inicializa el comportamiento de las alertas
 */
function initAlerts() {
    // Auto-cerrar alertas después de 5 segundos
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        // Añadir botón de cierre si no existe
        if (!alert.querySelector('.alert-close')) {
            const closeBtn = document.createElement('button');
            closeBtn.className = 'alert-close ml-auto';
            closeBtn.innerHTML = '<i class="fas fa-times"></i>';
            closeBtn.addEventListener('click', () => {
                alert.remove();
            });
            alert.appendChild(closeBtn);
        }
        
        // Auto-cerrar después de 5 segundos
        setTimeout(() => {
            alert.classList.add('opacity-0');
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
}

/**
 * Inicializa el comportamiento de los modales
 */
function initModals() {
    // Abrir modal
    document.querySelectorAll('[data-modal-target]').forEach(button => {
        button.addEventListener('click', () => {
            const modalId = button.getAttribute('data-modal-target');
            const modal = document.getElementById(modalId);
            
            if (modal) {
                const modalContent = modal.querySelector('.modal-content');
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                
                // Añadir animación
                if (modalContent) {
                    setTimeout(() => {
                        modalContent.classList.remove('scale-95', 'opacity-0');
                        modalContent.classList.add('scale-100', 'opacity-100');
                    }, 10);
                }
            }
        });
    });
    
    // Cerrar modal con animación
    const closeModal = (modal) => {
        const modalContent = modal.querySelector('.modal-content');
        
        if (modalContent) {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            
            // Esperar a que termine la animación
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }, 300);
        } else {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    };
    
    // Cerrar modal
    document.querySelectorAll('[data-modal-close], [id^="close"], [id^="cancel"]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = button.closest('.modal, [id$="Modal"]');
            if (modal) closeModal(modal);
        });
    });
    
    // Cerrar modal al hacer clic fuera
    document.querySelectorAll('.modal, [id$="Modal"]').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal(modal);
            }
        });
    });
}

/**
 * Inicializa los filtros de búsqueda
 */
function initSearchFilters() {
    const searchInputs = document.querySelectorAll('[data-search]');
    
    searchInputs.forEach(input => {
        input.addEventListener('input', () => {
            const target = input.getAttribute('data-search');
            const items = document.querySelectorAll(`[data-search-item="${target}"]`);
            const value = input.value.toLowerCase().trim();
            
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                const match = text.includes(value);
                
                item.style.display = match ? '' : 'none';
            });
        });
    });
}

/**
 * Inicializa los controles de cantidad
 */
function initQuantityControls() {
    document.querySelectorAll('.quantity-control').forEach(control => {
        const input = control.querySelector('input');
        const decreaseBtn = control.querySelector('.decrease');
        const increaseBtn = control.querySelector('.increase');
        
        if (input && decreaseBtn && increaseBtn) {
            decreaseBtn.addEventListener('click', () => {
                let value = parseInt(input.value) || 0;
                if (value > parseInt(input.getAttribute('min') || 1)) {
                    input.value = value - 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
            
            increaseBtn.addEventListener('click', () => {
                let value = parseInt(input.value) || 0;
                const max = parseInt(input.getAttribute('max'));
                if (!max || value < max) {
                    input.value = value + 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
    });
}

/**
 * Inicializa la página de POS
 */
function initPOS() {
    // Filtrar productos por categoría
    const categoryButtons = document.querySelectorAll('[data-category]');
    const productItems = document.querySelectorAll('[data-category-item]');
    
    categoryButtons.forEach(button => {
        button.addEventListener('click', () => {
            // Actualizar botón activo
            categoryButtons.forEach(btn => btn.classList.remove('bg-primary', 'text-white'));
            button.classList.add('bg-primary', 'text-white');
            
            const category = button.getAttribute('data-category');
            
            productItems.forEach(item => {
                if (category === 'all' || item.getAttribute('data-category-item') === category) {
                    item.classList.remove('hidden');
                    // Añadir animación de aparición
                    item.classList.add('animate-fade-in');
                } else {
                    item.classList.add('hidden');
                    item.classList.remove('animate-fade-in');
                }
            });
        });
    });
    
    // Búsqueda de productos
    const searchInput = document.getElementById('product-search');
    if (searchInput) {
        // Función para filtrar productos con pequeño retraso para mejor rendimiento
        let searchTimeout;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const value = searchInput.value.toLowerCase().trim();
                let visibleCount = 0;
                
                // Si hay un valor de búsqueda, mostrar todos los productos y filtrar por texto
                if (value) {
                    // Desactivar filtro de categoría
                    categoryButtons.forEach(btn => btn.classList.remove('bg-primary', 'text-white'));
                    document.querySelector('[data-category="all"]').classList.add('bg-primary', 'text-white');
                    
                    productItems.forEach(item => {
                        const productName = item.querySelector('.product-name').textContent.toLowerCase();
                        if (productName.includes(value)) {
                            item.classList.remove('hidden');
                            item.classList.add('animate-fade-in');
                            visibleCount++;
                        } else {
                            item.classList.add('hidden');
                            item.classList.remove('animate-fade-in');
                        }
                    });
                } else {
                    // Si no hay búsqueda, volver al filtro de categoría activo
                    const activeCategory = document.querySelector('[data-category].bg-primary').getAttribute('data-category');
                    
                    productItems.forEach(item => {
                        if (activeCategory === 'all' || item.getAttribute('data-category-item') === activeCategory) {
                            item.classList.remove('hidden');
                            item.classList.add('animate-fade-in');
                            visibleCount++;
                        } else {
                            item.classList.add('hidden');
                            item.classList.remove('animate-fade-in');
                        }
                    });
                }
                
                // Mostrar mensaje si no hay resultados
                let noResultsMsg = document.getElementById('no-search-results');
                if (visibleCount === 0 && value !== '') {
                    if (!noResultsMsg) {
                        noResultsMsg = document.createElement('div');
                        noResultsMsg.id = 'no-search-results';
                        noResultsMsg.className = 'col-span-full py-8 text-center text-gray-500';
                        noResultsMsg.innerHTML = `
                            <i class="fas fa-search text-gray-300 text-4xl mb-3"></i>
                            <p>No se encontraron productos con "${value}"</p>
                        `;
                        document.querySelector('.products-container').appendChild(noResultsMsg);
                    } else {
                        noResultsMsg.innerHTML = `
                            <i class="fas fa-search text-gray-300 text-4xl mb-3"></i>
                            <p>No se encontraron productos con "${value}"</p>
                        `;
                        noResultsMsg.style.display = 'block';
                    }
                } else if (noResultsMsg) {
                    noResultsMsg.style.display = 'none';
                }
            }, 300);
        });
        
        // Limpiar búsqueda al presionar Escape
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.dispatchEvent(new Event('input'));
            }
        });
    }
    
    // Inicializar selección de método de pago
    const paymentOptions = document.querySelectorAll('.payment-method-option');
    
    if (paymentOptions.length > 0) {
        paymentOptions.forEach(option => {
            const radio = option.querySelector('input[type="radio"]');
            
            // Establecer estado inicial
            if (radio.checked) {
                option.classList.add('border-primary', 'bg-primary-50');
            }
            
            // Manejar clic en la opción
            option.addEventListener('click', () => {
                // Desmarcar todas las opciones
                paymentOptions.forEach(opt => {
                    opt.classList.remove('border-primary', 'bg-primary-50');
                    opt.querySelector('input[type="radio"]').checked = false;
                });
                
                // Marcar la opción seleccionada
                radio.checked = true;
                option.classList.add('border-primary', 'bg-primary-50');
            });
        });
    }
    
    // Actualizar total del carrito
    function updateCartTotal() {
        const cartItems = document.querySelectorAll('.cart-item');
        let total = 0;
        
        cartItems.forEach(item => {
            const price = parseFloat(item.getAttribute('data-price'));
            const quantity = parseInt(item.querySelector('.item-quantity').value);
            total += price * quantity;
        });
        
        document.getElementById('cart-total').textContent = formatCurrency(total);
        document.getElementById('checkout-total').textContent = formatCurrency(total);
    }
    
    // Formatear moneda
    function formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(amount);
    }
    
    // Actualizar cantidad en carrito
    document.querySelectorAll('.item-quantity').forEach(input => {
        input.addEventListener('change', updateCartTotal);
    });
    
    // Eliminar item del carrito
    document.querySelectorAll('.remove-item').forEach(button => {
        button.addEventListener('click', () => {
            button.closest('.cart-item').remove();
            updateCartTotal();
        });
    });
    
    // Inicializar total del carrito
    updateCartTotal();
}

/**
 * Inicializa la página de Inventario
 */
function initInventory() {
    // Función para abrir el modal de restock con datos del ingrediente
    window.openRestockModalForIngredient = function(id, name, price) {
        document.getElementById('ingredient_id').value = id;
        document.getElementById('ingredient_name').value = name;
        document.getElementById('purchase_price').value = price;
        
        // Abrir modal
        const modal = document.getElementById('restockModal');
        if (modal) {
            modal.classList.remove('hidden');
            const modalContent = modal.querySelector('.modal-content');
            if (modalContent) {
                setTimeout(() => {
                    modalContent.classList.remove('scale-95', 'opacity-0');
                    modalContent.classList.add('scale-100', 'opacity-100');
                }, 10);
            }
        }
    };
    
    // Implementar búsqueda de ingredientes
    const searchInput = document.getElementById('searchIngredient');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('tbody tr[data-ingredient-name]');
            let hasResults = false;
            
            rows.forEach(row => {
                const ingredientName = row.getAttribute('data-ingredient-name');
                if (ingredientName.includes(searchTerm)) {
                    row.classList.remove('hidden');
                    hasResults = true;
                } else {
                    row.classList.add('hidden');
                }
            });
            
            // Mostrar mensaje si no hay resultados
            const noResultsRow = document.getElementById('noSearchResults');
            if (!hasResults && !noResultsRow && searchTerm !== '') {
                const tbody = document.querySelector('tbody');
                const newRow = document.createElement('tr');
                newRow.id = 'noSearchResults';
                newRow.innerHTML = `
                    <td colspan="7" class="py-8 px-6 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center">
                            <i class="fas fa-search text-4xl text-gray-300 mb-3"></i>
                            <p>No se encontraron ingredientes con "${searchTerm}"</p>
                        </div>
                    </td>
                `;
                tbody.appendChild(newRow);
            } else if ((hasResults || searchTerm === '') && noResultsRow) {
                noResultsRow.remove();
            }
        });
        
        // Limpiar búsqueda con Escape
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.dispatchEvent(new Event('input'));
            }
        });
    }
}

/**
 * Inicializa la página de Reportes
 */
function initReports() {
    // Implementar funcionalidades específicas de reportes si es necesario
}
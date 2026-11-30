//Immediately-Invoked Function Expression (IIFE)
(function(){
    // Este es el id de la ventana modal
    const infoProduct = $("#infoProduct");
    
    // Evento click en todos los enlaces del producto con clase `open-info-product`
    $( "a.open-info-product" ).click(function(event) {      
        // Nos prevenimos de que el enlace no recargue la página
        event.preventDefault();

        // Hemos añadido el atributo `data-id` para poder saber que producto pedir 
        const id = $( this ).attr('data-id');
        // Esta es la ruta a la api
        const href = `/api/productos/${id}`;
        fetch(href)
          .then(response => {
            if (!response.ok) {
              throw new Error(`Error HTTP: ${response.status}`);
            }
            return response.json();
          })
          .then(data => {
            // Cuando devuelve los datos, `data` tiene los datos en json y ya puedo
            // sustituir la plantilla con los datos correctos
            $(infoProduct).find("#productName").text(data.name);
            $(infoProduct).find("#productPrice").text(data.price);
            $(infoProduct).find("#productImage").attr("src", "/img/" + data.photo);

            // Mostrar la ventana
            infoProduct.modal('show');
          })
          .catch(error => {
            console.error('Error al cargar el producto:', error);
          });
        });
    // La ventana tiene un botón con la clase `closeInfoProduct` que haremos que esconda la modal
    $(".closeInfoProduct").click(function (e) {
      infoProduct.modal('hide');
    });

    // Este es el id de la ventana modal del carro
    const cartModal = $("#cart-modal");

    // Evento click en todos los enlaces del producto con clase `open-cart-product`
    $("a.open-cart-product").click(function(event) {
        // Nos prevenimos de que el enlace no recargue la página
        event.preventDefault();

        // Hemos añadido el atributo `data-id` para poder saber que producto añadir
        const id = $(this).attr('data-id');
        // Esta es la ruta a la api para añadir al carro
        const href = `/api/productos/cart/add/${id}`;
        fetch(href, { method: 'POST' })
          .then(response => {
            if (!response.ok) {
              throw new Error(`Error HTTP: ${response.status}`);
            }
            return response.json();
          })
          .then(cartData => {
            // Actualizamos el contador total del carro en la barra de navegación
            if (typeof cartData.totalItems !== 'undefined') {
              $("#totalItems").text(`(${cartData.totalItems})`);
            }

            // Buscamos el producto añadido dentro de los items del carro
            const items = Array.isArray(cartData.items) ? cartData.items : [];
            const currentItem = items.find(item => Number(item.id) === Number(id)) || items[items.length - 1];

            if (currentItem) {
              // Sustituimos los datos de la modal del carro con el producto
              $(cartModal).find("#data-container img").attr("src", "/img/" + currentItem.photo);
              $(cartModal).find("#data-container .name").text(currentItem.name);
              $(cartModal).find("#data-container #quantity").val(currentItem.quantity ?? 1);
              $(cartModal).find("#data-container .update").attr("data-id", currentItem.id);
            }

            // Mostrar la ventana
            cartModal.modal('show');
          })
          .catch(error => {
            console.error('Error al añadir el producto al carro:', error);
          });
    });

    // La ventana tiene un botón con la clase `closeCart` que haremos que esconda la modal
    $(".closeCart").click(function (e) {
      cartModal.modal('hide');
    });
})();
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
        // Esta es la ruta para añadir al carro
        const href = `/cart/add/${id}`;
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

            // Sustituimos los datos de la modal del carro con el producto
            const productId = cartData.id ?? id;
            $(cartModal).find("#data-container img").attr("src", "/img/" + cartData.photo);
            $(cartModal).find("#data-container .name").text(cartData.name);
            $(cartModal).find("#data-container #quantity").val(cartData.quantity ?? 1);
            $(cartModal).find("#data-container .update").attr("data-id", productId);

            // Mostrar la ventana
            cartModal.modal('show');
          })
          .catch(error => {
            console.error('Error al añadir el producto al carro:', error);
          });
    });

    // Evento click en el botón `update` dentro de la ventana del carro
    $(cartModal).on("click", ".update", function(event) {
        event.preventDefault();

        const id = $(this).attr("data-id");
        const quantity = parseInt($(cartModal).find("#quantity").val(), 10);

        fetch("/cart/products/update", {
            method: "PATCH",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest"
            },
            body: JSON.stringify({ id: Number(id), quantity: quantity })
        })
          .then(response => {
            if (!response.ok) {
              throw new Error(`Error HTTP: ${response.status}`);
            }
            return response.json();
          })
          .then(data => {
            if (typeof data.totalItems !== 'undefined') {
              $("#totalItems").text(`(${data.totalItems})`);
            }
            if (typeof data.quantity !== 'undefined') {
              $(cartModal).find("#quantity").val(data.quantity);
            }
          })
          .catch(error => {
            console.error('Error al actualizar el carro:', error);
          });
    });

    // Evento click en el botón `Remove from cart` dentro de la vista del carro
    $(document).on("click", ".remove-item", function(event) {
        event.preventDefault();

        const id = $(this).attr("data-id");

        fetch("/cart/delete", {
            method: "DELETE",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest"
            },
            body: JSON.stringify({ id: Number(id) })
        })
          .then(response => {
            if (!response.ok) {
              throw new Error(`Error HTTP: ${response.status}`);
            }
            return response.json();
          })
          .then(data => {
            $(`#item-${id}`).hide('slow', function(){
                $(`#item-${id}`).remove();
            });

            if (typeof data.totalCart !== 'undefined') {
              const formattedTotal = Number(data.totalCart).toLocaleString('es-ES', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
              });
              $("#totalCart").text(`Total ${formattedTotal} €`);
            }

            if (typeof data.totalItems !== 'undefined') {
              $("#totalItems").text(`(${data.totalItems})`);
            }
          })
          .catch(error => {
            console.error('Error al eliminar el producto del carro:', error);
          });
    });

    // La ventana tiene un botón con la clase `closeCart` que haremos que esconda la modal
    $(".closeCart").click(function (e) {
      cartModal.modal('hide');
    });
})();
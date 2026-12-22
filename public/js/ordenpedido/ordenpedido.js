$(document).ready(function () {

    /* ===============================
       VARIABLES GENERALES
       =============================== */

    var carpeta = $("#carpeta").val();
    let filaCount = 0;

    // Inicializar totales y visibilidad de campos
    setTimeout(() => {
        calcularTotalPedido();
        if (typeof actualizarVisibilidadTipoCambioServicio === 'function') {
            actualizarVisibilidadTipoCambioServicio();
        }
    }, 500);

    // Activar pestaña por hash en la URL
    var hash = window.location.hash;
    if (hash) {
        if (hash === "#consoldadogeneralterminado") {
            $('.nav-tabs a[href="#consoldadogeneral"]').tab('show');
        } else if (hash === "#ordenpedidoconsolidadoterminado") {
            $('.nav-tabs a[href="#ordenpedidoconsolidado"]').tab('show');
        } else {
            $('.nav-tabs a[href="' + hash + '"]').tab('show');
        }
    }

    /* ===============================
       FUNCIÓN MODAL BONITO (ÚNICA)
       =============================== */

    function modalBonito({ tipo, icono, titulo, mensaje, ancho = '360px', confirmar = false, onConfirm = null }) {

        const colores = {
            error: ['#ff416c', '#ff4b2b'],
            warn: ['#f7971e', '#ffd200'],
            info: ['#4facfe', '#00f2fe'],
            success: ['#00b09b', '#96c93d']
        };

        const botonesPorTipo = {
            error: 'btn-red',
            warn: 'btn-orange',
            success: 'btn-green',
            info: 'btn-blue'
        };

        const grad = colores[tipo] || colores.info;
        const claseBoton = botonesPorTipo[tipo] || 'btn-blue';

        const contenido = `
            <div style="position:relative;text-align:center;padding:40px 20px 25px;">
                <div style="
                    position:absolute;top:0;left:0;
                    width:100%;height:10px;
                    background:linear-gradient(135deg,${grad[0]},${grad[1]});
                    border-radius:6px 6px 0 0;">
                </div>

                <div style="
                    width:90px;height:90px;
                    border-radius:50%;
                    background:linear-gradient(135deg,${grad[0]},${grad[1]});
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    margin:0 auto 18px;
                    box-shadow:0 12px 25px rgba(0,0,0,.25);">
                    <span style="font-size:42px;color:white;">${icono}</span>
                </div>

                <h3 style="margin:0;font-weight:600;color:#2c3e50;">
                    ${titulo}
                </h3>

                <p style="margin-top:12px;font-size:15px;color:#555;">
                    ${mensaje}
                </p>
            </div>
        `;

        if (confirmar) {
            $.confirm({
                title: false,
                content: contenido,
                boxWidth: ancho,
                useBootstrap: false,
                animation: 'scale',
                buttons: {
                    confirmar: {
                        text: 'Guardar',
                        btnClass: 'btn-blue', // 👈 siempre azul
                        action: onConfirm
                    },
                    cancelar: {
                        text: 'Cancelar'
                    }
                }
            });
        } else {
            $.alert({
                title: false,
                content: contenido,
                boxWidth: ancho,
                useBootstrap: false,
                buttons: {
                    ok: {
                        text: 'OK',
                        btnClass: claseBoton
                    }
                }
            });
        }
    }

    $(document).on('click', '.subir-archivo', function () {

        var idPedido = $(this).data('id');

        $('#pedidoSeleccionado').val(idPedido);

        $('#filePedido').trigger('click');

    });

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    $('#filePedido').on('change', function () {

        let archivo = this.files[0];

        if (!archivo) {
            alert('No se seleccionó ningún archivo');
            return;
        }

        let idPedido = $('#pedidoSeleccionado').val();

        if (!idPedido) {
            alert('No se encontró el pedido');
            return;
        }

        let formData = new FormData();
        formData.append('archivo', archivo);
        formData.append('id_pedido', idPedido);
        //formData.append('_token', '{{ csrf_token() }}');

        modalBonito({
            tipo: 'info',
            icono: '📝',
            titulo: 'Confirmar registro',
            mensaje: '¿Deseas guardar el informe de la <b>Orden de Pedido</b>?',
            confirmar: true,
            onConfirm: function () {

                // Abrimos cargando solo cuando el usuario confirma
                abrircargando();

                $.ajax({
                    type: "POST",
                    url: carpeta + "/subir-archivo-pedido",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (resp) {
                        debugger;
                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Operación exitosa',
                            mensaje: 'El archivo fue registrado correctamente.'
                        });

                        // 🔹 Dejamos el cargando activo y recargamos
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    },

                    error: function (xhr) {
                        debugger;
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: xhr.responseJSON?.message ||
                                'Ocurrió un error al guardar el archivo.'
                        });
                        cerrarcargando(); // Cerramos solo si hay error
                    },
                });
            }
        });

    });

    /* ===============================
       REGISTRAR ORDEN DE PEDIDO
       =============================== */

    /* ===============================
   REGISTRAR ORDEN DE PEDIDO
   =============================== */

    $(".ordenpedidoprincipal").on('click', '#asignarordenpedido', function (e) {
        e.preventDefault();

        let _token = $('#token').val();
        let fec_pedido = $('#fec_pedido').val();
        let cod_periodo = $('#cod_periodo').val();
        let cod_anio = $('#cod_anio').val();
        let cod_empr = $('#cod_empr').val();
        let cod_centro = $('#cod_centro').val();
        let cod_tipo_pedido = $('#cod_tipo_pedido').val();
        let cod_trabajador_solicita = $('#cod_trabajador_solicita').val();
        let cod_trabajador_autoriza = $('#cod_trabajador_autoriza').val();
        let cod_trabajador_confirma = $('#cod_trabajador_confirma').length ? $('#cod_trabajador_confirma').val() : '';
        let txt_trabajador_confirma = $('#txt_trabajador_confirma').length ? $('#txt_trabajador_confirma').val() : '';
        let cod_trabajador_aprueba_ger = $('#cod_trabajador_aprueba_ger').val();
        let cod_trabajador_aprueba_adm = $('#cod_trabajador_aprueba_adm').val();
        let txt_glosa = $('#txt_glosa').val();
        let cod_estado = $('#cod_estado').val();
        let cod_area = $('#cod_area').val();
        let orden_pedido_id = $('#orden_pedido_id').val();

        let opcion = !orden_pedido_id ? 'I' : 'U';

        /* ========= VALIDACIONES ========= */

        function errorCampo(mensaje) {
            modalBonito({
                tipo: 'error',
                icono: '❌',
                titulo: 'Campos obligatorios',
                mensaje: mensaje
            });
        }

        if (!cod_anio) return errorCampo('Debe seleccionar:<br><b>Año</b>');
        if (!cod_periodo) return errorCampo('Debe seleccionar:<br><b>Mes</b>');
        if (!cod_tipo_pedido) return errorCampo('Debe seleccionar:<br><b>Tipo Pedido</b>');
        if (!cod_trabajador_autoriza) return errorCampo('Debe seleccionar:<br><b>Usuario Autoriza</b>');
        if ($('#cod_trabajador_aprueba_ger').is(':visible') && !cod_trabajador_aprueba_ger) return errorCampo('Debe seleccionar:<br><b>Usuario Aprueba Gerencia</b>');
        if ($('#cod_trabajador_aprueba_adm').is(':visible') && !cod_trabajador_aprueba_adm) return errorCampo('Debe seleccionar:<br><b>Usuario Aprueba Administración</b>');
        if (!txt_glosa) return errorCampo('Debe completar:<br><b>Observación</b>');

        /* ========= DETALLE ========= */

        let detalles = [];
        $('#tabla_detalle_pedido tbody tr').each(function () {
            let tds = $(this).find('td');
            detalles.push({
                cod_producto: tds.eq(1).text().trim(),
                nom_producto: tds.eq(2).text().trim(),
                cod_categoria: tds.eq(9).text().trim(),
                nom_categoria: tds.eq(4).text().trim(),
                cantidad: (tds.eq(5).find('input').length > 0)
                    ? (parseInt(tds.eq(5).find('input').val()) || 0)
                    : (parseInt(tds.eq(5).text().trim()) || 0),
                precio: (tds.eq(6).find('input').length > 0)
                    ? (parseFloat(tds.eq(6).find('input').val().replace(/[^\d.-]/g, '')) || 0)
                    : (parseFloat(tds.eq(6).text().replace(/[^\d.-]/g, '')) || 0),
                txt_observacion: tds.eq(8).text().trim(),
                ind_material_servicio: tds.eq(3).text().trim() === 'SERVICIO' ? 'S' : 'M',
                opcion_detalle: 'I',
                detalle_id: null
            });
        });

        if (detalles.length === 0) {
            modalBonito({
                tipo: 'warn',
                icono: '🛒',
                titulo: 'No hay productos',
                mensaje: 'Debe agregar al menos <b>un producto</b>.'
            });
            return;
        }

        /* ========= CONFIRMAR ========= */

        let formData = new FormData();

        formData.append('_token', _token);
        formData.append('fec_pedido', fec_pedido);
        formData.append('cod_periodo', cod_periodo);
        formData.append('cod_anio', cod_anio);
        formData.append('cod_empr', cod_empr);
        formData.append('cod_centro', cod_centro);
        formData.append('cod_tipo_pedido', cod_tipo_pedido);
        formData.append('cod_trabajador_solicita', cod_trabajador_solicita);
        formData.append('cod_trabajador_autoriza', cod_trabajador_autoriza);
        formData.append('cod_trabajador_confirma', cod_trabajador_confirma);
        formData.append('txt_trabajador_confirma', txt_trabajador_confirma);
        formData.append('cod_trabajador_aprueba_ger', cod_trabajador_aprueba_ger);
        formData.append('cod_trabajador_aprueba_adm', cod_trabajador_aprueba_adm);
        formData.append('txt_glosa', txt_glosa);
        formData.append('cod_estado', cod_estado);
        formData.append('cod_area', cod_area);
        formData.append('orden_pedido_id', orden_pedido_id);
        formData.append('opcion', opcion);

        formData.append('array_detalle', JSON.stringify(detalles));

        let archivos = $('#formFile')[0].files;

        if (archivos.length > 0) {
            for (let i = 0; i < archivos.length; i++) {
                formData.append('select_file[]', archivos[i]);
            }
        }

        modalBonito({
            tipo: 'info',
            icono: '📝',
            titulo: 'Confirmar registro',
            mensaje: '¿Deseas guardar la <b>Orden de Pedido</b>?',
            confirmar: true,
            onConfirm: function () {
                var self = this;
                if (self.buttons && self.buttons.confirmar) {
                    self.buttons.confirmar.disable();
                    self.buttons.cancelar.disable();
                }

                // Desactivar el botón en la página principal para evitar clics dobles
                $('#asignarordenpedido').prop('disabled', true).addClass('disabled');

                // Abrimos cargando solo cuando el usuario confirma
                abrircargando();

                $.ajax({
                    type: "POST",
                    url: carpeta + "/registrar_orden_pedido",
                    data: formData, /*{
                        _token,
                        fec_pedido,
                        cod_periodo,
                        cod_anio,
                        cod_empr,
                        cod_centro,
                        cod_tipo_pedido,
                        cod_trabajador_solicita,
                        cod_trabajador_autoriza,
                        cod_trabajador_aprueba_ger,
                        cod_trabajador_aprueba_adm,
                        txt_glosa,
                        cod_estado,
                        cod_area,
                        orden_pedido_id,
                        opcion,
                        array_detalle: detalles
                    },*/
                    processData: false,
                    contentType: false,
                    success: function (resp) {
                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Operación exitosa',
                            mensaje: 'La Orden de Pedido fue registrada correctamente.'
                        });

                        // 🔹 Dejamos el cargando activo y recargamos
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    },

                    error: function (xhr) {
                        debugger;
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: xhr.responseJSON?.message ||
                                'Ocurrió un error al guardar la Orden de Pedido.'
                        });

                        // Re-habilitar el botón en la página en caso de error
                        $('#asignarordenpedido').prop('disabled', false).removeClass('disabled');

                        cerrarcargando(); // Cerramos solo si hay error
                    },
                });
            }
        });
    });

    $(".reporteordenpedidoestado").on('click', '#anio', function (e) {

        e.preventDefault();
        let anio = $('#anio').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/cargar-periodo-orden-pedido", "ajax_periodo")

    });

    $(".reporteordenpedidoestado").on('click', '.buscarreporteordenpedidoestado', function (e) {

        e.preventDefault();
        let anio = $('#anio').val();
        let periodo = $('#periodo').val();
        let centro = $('#centro').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            anio: anio,
            periodo: periodo,
            centro: centro
        };

        ajax_normal(data, "/listar-reporte-orden-pedido-estado")

    });

    $(".reporteordenpedidoestado").on('click', '.descargarreporteordenpedidoestado', function () {

        event.preventDefault();
        let periodo = $('#periodo').val();
        let anio = $('#anio').val();

        if (periodo === '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }

        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        $('#formdescargar').submit();

    });

    // ============================================
    // TERMINAR ORDEN DE PEDIDO RESUMEN (ESTADO_TEMP = ETM8)
    // ============================================
    $(document).on('click', '#btnTerminarPedido', function (e) {
        e.preventDefault();

        let idPedido = $('#pedidoSeleccionadoParaTerminar').val();

        if (!idPedido) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠',
                titulo: 'Sin Seleccionar',
                mensaje: 'Debe seleccionar al menos un pedido aprobado para cambiar a Terminado.'
            });
            return;
        }

        let totalPedidos = idPedido.split(',').length;
        let msgConfirmacion = totalPedidos === 1
            ? '¿Deseas marcar la <b>Orden de Pedido ' + idPedido + '</b> como TERMINADA?'
            : '¿Deseas marcar las <b>' + totalPedidos + ' Órdenes de Pedido (' + idPedido + ')</b> como TERMINADAS?';

        modalBonito({
            tipo: 'info',
            icono: '📝',
            titulo: 'Confirmar Terminar Pedido',
            mensaje: msgConfirmacion,
            confirmar: true,
            onConfirm: function () {
                abrircargando();

                $.ajax({
                    type: "POST",
                    url: carpeta + "/ajax-terminar-resumen-op",
                    data: {
                        _token: $('#token').val(),
                        id_pedido: idPedido
                    },
                    success: function (resp) {
                        cerrarcargando();
                        if (resp.success) {
                            modalBonito({
                                tipo: 'success',
                                icono: '✔',
                                titulo: 'Operación exitosa',
                                mensaje: resp.mensaje || 'El pedido fue marcado como TERMINADO.'
                            });

                            // Recargar solo la tabla en lugar de toda la página para mejorar la navegacion AJAX o recargar full
                            // Como la vista usa actionListarAjaxBuscarResumenOP en la vista resumen vamos a disparar buscarpedidoresumen
                            setTimeout(() => {
                                $('.buscarpedidoresumen').trigger('click');
                            }, 1500);

                        } else {
                            modalBonito({
                                tipo: 'error',
                                icono: '❌',
                                titulo: 'Error',
                                mensaje: resp.mensaje || 'Ocurrió un error al procesar la solicitud.'
                            });
                        }
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'Error de servidor: ' + (xhr.responseJSON?.message || xhr.statusText)
                        });
                    }
                });
            }
        });
    });

    $("#empresa_id").on('change', function (e) {
        //$(".ordenpedidoprincipal").on('change', '#empresa_id', function () {

        e.preventDefault();
        let empresa_id = $('#empresa_id').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            empresa_id: empresa_id
        };
        /*
                $.ajax({
                    type: "POST",
                    url: carpeta + "/cargar-periodo-consolidado",
                    data: {
                        _token: _token,
                        empresa_id: empresa_id
                    },
                    success: function (res) {
                        debugger;

                    },
                    error: function (res) {
                        debugger;
                        error500(res);
                    }
                });*/

        //ajax_normal_combo(data, "/cargar-periodo-consolidado", "ajax_periodo")
    });

    /* ===============================
       FILTRO POR TIPO DE PRODUCTO
       =============================== */

    // Inicializar Select2 con búsqueda AJAX en #producto_id
    $('#producto_id').select2({
        ajax: {
            url: carpeta + '/ajax-buscar-producto',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    term: params.term,
                    tipo: $('#tipo_material_servicio').val(),
                    cod_empr: $('#cod_empr').val(),
                    _token: $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content')
                };
            },
            processResults: function (data) {
                return {
                    results: data
                };
            },
            cache: true
        },
        placeholder: 'Buscar producto...',
        minimumInputLength: 1,
        width: '100%'
    });

    // Mapear los datos del producto al seleccionarlo
    $('#producto_id').on('select2:select', function (e) {
        let data = e.params.data;
        let option = $('#producto_id option:selected');

        // Asignar data attributes dinámicamente para compatibilidad con la lógica existente
        option.data('nombre', data.NOM_PRODUCTO);
        option.data('unidad', data.UNIDAD);
        option.data('codcategoria', data.COD_UNIDAD);
        option.data('precio', data.PRECIO);
        option.data('indmaterialservicio', data.IND_MATERIAL_SERVICIO);

        // Disparar el evento change para actualizar la UI
        $('#producto_id').trigger('change');
    });

    $(document).on('select2:opening', '#producto_id', function (e) {
        var tipo = $('#tipo_material_servicio').val();
        if (!tipo) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠️',
                titulo: 'Seleccione Tipo',
                mensaje: 'Debe seleccionar primero el <b>TIPO DE PRODUCTO</b> (Material o Servicio) para poder buscar.'
            });
            e.preventDefault();
        }
    });

    function actualizarVisibilidadTipoCambioServicio() {
        var tipo = $('#tipo_material_servicio').val();
        if (tipo === 'S') {
            $('#alerta-tipo-cambio-servicio').stop(true, true).fadeIn(250);
        } else {
            $('#alerta-tipo-cambio-servicio').stop(true, true).fadeOut(200);
        }
    }

    $(document).on('change', '#tipo_material_servicio', function () {
        var tipo = $(this).val();

        // VALIDACIÓN: Si es SERVICIO (S), cantidad = 1 y bloqueado
        if (tipo === 'S') {
            $('#cantidad').val(1).prop('disabled', true);
            $('#alerta-tipo-cambio-servicio').stop(true, true).fadeIn(250);
        } else {
            $('#cantidad').val('').prop('disabled', false);
            $('#alerta-tipo-cambio-servicio').stop(true, true).fadeOut(200);
        }

        // Limpiar el producto seleccionado y vaciar opciones anteriores
        $('#producto_id').empty().append('<option value="">Buscar producto...</option>').val(null).trigger('change');

        // Cambiar nombre del botón según el tipo
        if (tipo === 'M') {
            $('#agregar_producto').html('<i class="fa fa-plus"></i> Agregar Material');
        } else if (tipo === 'S') {
            $('#agregar_producto').html('<i class="fa fa-plus"></i> Agregar Servicio');
        } else {
            $('#agregar_producto').html('<i class="fa fa-plus"></i> Agregar Producto');
        }
    });

    $(document).on('change', '#producto_id', function () {
        let option = $('#producto_id option:selected');
        let unidad = option.data('unidad');
        let indMaterialServicio = option.data('indmaterialservicio');
        let precio = option.data('precio');

        if (unidad) {
            $('#unidad').val(unidad);

            if (indMaterialServicio === 'S') {
                $('.div-precio-servicio').fadeIn();
                $('#div-observacion').removeClass('col-md-3').addClass('col-md-2');
                $('#cantidad').val(1).prop('disabled', true);
                $('#precio_servicio').val(precio || '0.00').focus();
            } else {
                $('.div-precio-servicio').fadeOut();
                $('#div-observacion').removeClass('col-md-2').addClass('col-md-3');
                $('#cantidad').val('').prop('disabled', false).focus();
                $('#precio_servicio').val('0.00');
            }
        } else {
            $('#unidad').val('');
            $('.div-precio-servicio').fadeOut();
            $('#div-observacion').removeClass('col-md-2').addClass('col-md-3');
            $('#precio_servicio').val('0.00');

            // Si el tipo general sigue siendo Servicio, mantener cantidad 1 y bloqueado
            if ($('#tipo_material_servicio').val() === 'S') {
                $('#cantidad').val(1).prop('disabled', true);
            } else {
                $('#cantidad').val('').prop('disabled', false);
            }
        }
    });

    /* ===============================
       CARGAR TIPO SEGÚN MES
       =============================== */
    $(document).on('change', '#cod_periodo', function () {

        let codPeriodo = $(this).val();
        let tipoPedidoSelect = $('#cod_tipo_pedido');

        if (!codPeriodo) {
            tipoPedidoSelect.val('').trigger('change');
            return;
        }

        // Verificar si la variable global existe
        if (typeof registrosPeriodos === 'undefined' || !Array.isArray(registrosPeriodos)) {
            console.error('La variable registrosPeriodos no está definida o no es un array.');
            return;
        }

        // Obtener mes del periodo seleccionado (comparación flexible)
        let periodo = registrosPeriodos.find(p => String(p.COD_PERIODO).trim() === String(codPeriodo).trim());

        if (periodo) {

            if (periodo.anio) {
                $('#cod_anio').val(periodo.anio).trigger('change');
            }

            let mesPeriodo = parseInt(periodo.mes);
            let anioPeriodoNum = parseInt(periodo.anio) || new Date().getFullYear();
            let fechaActual = new Date();
            let mesActual = fechaActual.getMonth() + 1; // Enero es 0 en JS
            let anioActual = fechaActual.getFullYear();
            let codTipo = '';

            if (anioPeriodoNum > anioActual || (anioPeriodoNum === anioActual && mesActual < mesPeriodo)) {
                codTipo = 'TOP0000000000002'; // PROGRAMADO
            } else {
                codTipo = 'TOP0000000000003'; // NO PROGRAMADO
            }

            // Asignamos valor (el select permanece deshabilitado según el requerimiento)
            tipoPedidoSelect.val(codTipo).trigger('change');

            console.log('Tipo de pedido asignado:', codTipo, 'Mes Periodo:', mesPeriodo, 'Mes Actual:', mesActual);
        } else {
            console.warn('No se encontró el periodo en los registros:', codPeriodo);
        }
    });

    $(document).on('change', '#cod_centro', function () {
        // Si estamos editando un pedido existente, no recalculamos el correlativo
        if ($('#orden_pedido_id').val()) {
            return;
        }

        let cod_centro = $(this).val();
        let cod_empr = $('#cod_empr').val();
        let _token = $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content') || $('#token').val();

        if (!cod_centro || !cod_empr) {
            return;
        }

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-obtener-correlativo-pedido",
            data: {
                _token: _token,
                cod_empr: cod_empr,
                cod_centro: cod_centro
            },
            success: function (res) {
                $('#nro_pedido').val(res);
            },
            error: function (xhr) {
                console.error("Error al obtener correlativo:", xhr);
            }
        });
    });

    $(document).on('change', '#cod_empr', function () {
        // Si estamos editando un pedido existente, no recalculamos sedes ni correlativo
        if ($('#orden_pedido_id').val()) {
            return;
        }

        let cod_empr = $(this).val();
        let cod_solicita = $('#cod_trabajador_solicita').val();
        let _token = $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content') || $('#token').val();

        // Si es el usuario especial IITR000000000482, actualizar sedes dinámicamente
        if (['IITR000000000482', 'ICTR000000000220', 'ICTR0000000220'].indexOf(cod_solicita) !== -1) {
            let $selectCentro = $('#cod_centro');
            $selectCentro.empty();

            if (cod_empr === 'IACHEM0000007086') {
                // COMERCIAL: BELLAVISTA y RIOJA
                $selectCentro.append(new Option('BELLAVISTA', 'CEN0000000000006', true, true));
                $selectCentro.append(new Option('RIOJA', 'CEN0000000000004', false, false));
            } else {
                // INTERNACIONAL: CHICLAYO y LIMA
                $selectCentro.append(new Option('CHICLAYO', 'CEN0000000000001', true, true));
                $selectCentro.append(new Option('LIMA', 'CEN0000000000002', false, false));
            }

            $selectCentro.trigger('change'); // Dispara el cálculo del correlativo
        } else {
            let cod_centro = $('#cod_centro').val();
            if (cod_empr && cod_centro) {
                $.ajax({
                    type: "POST",
                    url: carpeta + "/ajax-obtener-correlativo-pedido",
                    data: {
                        _token: _token,
                        cod_empr: cod_empr,
                        cod_centro: cod_centro
                    },
                    success: function (res) {
                        $('#nro_pedido').val(res);
                    },
                    error: function (xhr) {
                        console.error("Error al obtener correlativo:", xhr);
                    }
                });
            }
        }

        // Cargar periodos para la nueva empresa
        if (cod_empr) {
            $.ajax({
                type: "POST",
                url: carpeta + "/ajax-obtener-periodos-empresa",
                data: {
                    _token: _token,
                    cod_empr: cod_empr
                },
                success: function (res) {
                    if (res.registrosPeriodos) {
                        registrosPeriodos = res.registrosPeriodos;
                    }
                    if (res.periodo_mes) {
                        let $selectPeriodo = $('#cod_periodo');
                        $selectPeriodo.empty();
                        $selectPeriodo.append(new Option('Seleccione Mes', ''));
                        $.each(res.periodo_mes, function (key, text) {
                            $selectPeriodo.append(new Option(text, key));
                        });
                        $selectPeriodo.trigger('change');
                    }
                },
                error: function (xhr) {
                    console.error("Error al obtener periodos de empresa:", xhr);
                }
            });
        }

        // Limpiar producto seleccionado para evitar inconsistencias de empresa
        $('#producto_id').empty().append('<option value="">Buscar producto...</option>').val(null).trigger('change');
    });

    /* ===============================
       AGREGAR PRODUCTO
       =============================== */

    $('#agregar_producto').click(function (e) {
        e.preventDefault();

        let option = $('#producto_id option:selected');
        let cod_producto = $('#producto_id').val();
        let nom_producto = option.data('nombre');
        let cod_categoria = option.data('codcategoria');
        let nom_categoria = option.data('unidad');
        let cantidad = $('#cantidad').val();
        let isServicio = option.data('indmaterialservicio') === 'S';

        let precio = isServicio
            ? parseFloat($('#precio_servicio').val()) || 0
            : parseFloat(option.data('precio')) || 0;

        let subtotal = parseFloat(cantidad) * precio;
        let txt_observacion = $('#txt_observacion').val();

        if (!cod_producto) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠',
                titulo: 'Atención',
                mensaje: 'Debe seleccionar un producto.'
            });
            return;
        }

        if (!cantidad || cantidad <= 0) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠',
                titulo: 'Atención',
                mensaje: 'Ingrese cantidad, debe ser mayor a 0.'
            });
            return;
        }

        if (isServicio && precio <= 0) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠',
                titulo: 'Atención',
                mensaje: 'Para servicios, el precio debe ser mayor a 0.'
            });
            return;
        }

        if (!cod_categoria) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠',
                titulo: 'Atención',
                mensaje: 'Coordinar con el área de compras para configurar su unidad.'
            });
            return;
        }

        if (!precio || precio <= 0) {
            if (!isServicio) {
                modalBonito({
                    tipo: 'warn',
                    icono: '⚠',
                    titulo: 'Precio no configurado',
                    mensaje: nom_producto + ' - coordinar con el área de compras el precio del producto.'
                });
                return;
            }
        }

        let existe = false;
        $('#tabla_detalle_pedido tbody tr').each(function () {
            if ($(this).find('td:eq(1)').text() === cod_producto) {
                existe = true;
                return false;
            }
        });

        if (existe) {
            modalBonito({
                tipo: 'error',
                icono: '❌',
                titulo: 'Producto ya agregado',
                mensaje: 'El producto ya está en el detalle.'
            });
            return;
        }

        filaCount++;

        let precioHtml = precio.toFixed(2);

        let isEditMode = $('#id_pedido').val() !== "";
        let cantidadHtml = isEditMode
            ? `<input type="number" class="form-control input-sm text-center edit-cantidad-pedido" value="${cantidad}" min="1" style="width: 70px; margin: 0 auto; font-weight: bold;">`
            : cantidad;

        let fila = `<tr data-id="${cod_producto}">
            <td class="text-center">${filaCount}</td>
            <td class="text-center">${cod_producto}</td>
            <td>${nom_producto}</td>
            <td class="text-center">${isServicio ? 'SERVICIO' : 'MATERIAL'}</td>
            <td class="text-center">${nom_categoria}</td>
            <td class="text-center">${cantidadHtml}</td>
            <td class="text-center col-precio">S/ ${precioHtml}</td>
            <td class="text-center subtotal">S/ ${subtotal.toFixed(2)}</td>
            <td>${txt_observacion}</td>
            <td style="display:none">${cod_categoria}</td>
        </tr>`;

        $('#tabla_detalle_pedido tbody').append(fila);
        calcularTotalPedido();

        $('#producto_id').val('').trigger('change');
        $('#txt_observacion').val('');
    });

    function calcularTotalPedido() {

        let totalPedido = 0;

        // Sumar subtotales
        $('#tabla_detalle_pedido tbody .subtotal').each(function () {
            let valor = $(this).text().replace(/[^\d.-]/g, '');
            totalPedido += parseFloat(valor) || 0;
        });

        $('#total_pedido').text('S/ ' + totalPedido.toFixed(2));

        if (typeof registrosMonto !== 'undefined' && Array.isArray(registrosMonto)) {

            // =========================
            // OBTENER UMBRALES
            // =========================

            let esPlanner = (typeof esPlannerMantenimiento !== 'undefined' && esPlannerMantenimiento) || ($('#fila_confirmado_por').length > 0);

            // Gerencia (para usuarios planner mantenimiento coge IICHMO0000000003 - 2000 soles, para el resto IICHMO0000000001)
            let codMontoGerencia = esPlanner ? 'IICHMO0000000003' : 'IICHMO0000000001';
            let configGerencia = registrosMonto.find(r => r.COD_MONTO === codMontoGerencia);
            let umbralGerencia = configGerencia ? parseFloat(configGerencia.MONTO) : (esPlanner ? 2000 : 0);

            // Administración
            let configAdminMaestra = registrosMonto.find(r => r.COD_MONTO === 'IICHMO0000000002');
            let umbralAdminMaestra = configAdminMaestra ? parseFloat(configAdminMaestra.MONTO) : 0;


            // =========================
            // LÓGICA GERENCIA
            // =========================
            // Para usuarios planner mantenimiento es mayor o igual (>= 2000)
            let superaGerencia = esPlanner ? (totalPedido >= umbralGerencia) : (totalPedido > umbralGerencia);

            let $wrapperGer = $('#fila_aprueba_ger').length ? $('#fila_aprueba_ger') : $('#cod_trabajador_aprueba_ger').closest('.col-md-6');
            let $wrapperAdm = $('#fila_aprueba_adm').length ? $('#fila_aprueba_adm') : $('#cod_trabajador_aprueba_adm').closest('.col-md-6');

            if (superaGerencia) {

                if ($wrapperGer.is(':hidden')) {

                    let textoAlerta = esPlanner
                        ? 'El monto total es <b>mayor o igual a ' + umbralGerencia.toFixed(2) + '</b>. Debe seleccionar el <b>Aprobador de Gerencia</b>.'
                        : 'El monto total <b>superó los ' + umbralGerencia.toFixed(2) + '</b>. Debe seleccionar el <b>Aprobador de Gerencia</b>.';

                    modalBonito({
                        tipo: 'warn',
                        icono: '⚠️',
                        titulo: 'Atención',
                        mensaje: textoAlerta
                    });
                }

                $wrapperGer.show();

            } else {

                $wrapperGer.hide();
                $('#cod_trabajador_aprueba_ger').val('').trigger('change');
            }


            // =========================
            // LÓGICA ADMINISTRACIÓN
            // =========================

            if (totalPedido > 0) {

                $wrapperAdm.show();

                // Valor base (0 – 800)
                let selectedAdmin = 'IATR000000000199';

                // Si supera 800 → cambia a IITR000000000391
                if (totalPedido > umbralAdminMaestra) {
                    selectedAdmin = 'IITR000000000391';
                }

                $('#cod_trabajador_aprueba_adm')
                    .val(selectedAdmin)
                    .trigger('change')
                    .prop('disabled', true);

            } else {

                $wrapperAdm.hide();
                $('#cod_trabajador_aprueba_adm')
                    .val('')
                    .trigger('change')
                    .prop('disabled', false);
            }
        }
    }

    $(document).on('input', '.edit-cantidad-pedido', function () {
        let fila = $(this).closest('tr');
        let cantidad = parseFloat($(this).val()) || 0;
        let precioTxt = fila.find('.col-precio').text().replace(/[^\d.-]/g, '');
        let precio = parseFloat(precioTxt) || 0;
        let subtotal = cantidad * precio;

        fila.find('.subtotal').text('S/ ' + subtotal.toFixed(2));
        calcularTotalPedido();
    });

    $(document).on('keyup change', '.edit-precio-pedido', function () {
        let input = $(this);
        let tr = input.closest('tr');
        let precio = parseFloat(input.val()) || 0;
        let cantidad = parseFloat(input.data('cantidad')) || 0;
        let subtotal = precio * cantidad;
        tr.find('.subtotal').text(subtotal.toFixed(2));
        calcularTotalPedido();
    });

    /* $('#cod_anio').on('change', function () {

             let anio    = $(this).val();
             let empresa = $('#cod_empr').val();
             let carpeta = $('#carpeta').val();

             $('#cod_periodo').html('<option value="">Cargando...</option>');

             if (!anio) {
                 $('#cod_periodo').html('<option value="">Seleccione Mes</option>');
                 return;
             }

             $.ajax({
                 type: 'POST',
                 url: carpeta + '/obtener-meses',
                 data: {
                     _token: $('#token').val(),
                     anio: anio,
                     empresa: empresa
                 },
                 success: function (data) {

                     let options = '<option value="">Seleccione Mes</option>';

                     $.each(data, function (key, value) {
                         options += `<option value="${key}">${value}</option>`;
                     });

                     $('#cod_periodo')
                         .html(options)
                         .prop('disabled', false)
                         .trigger('change'); // select2
                 },
                 error: function () {
                     alert('Error al cargar los meses');
                 }
             });
         });*/

    /* ===============================
       SELECCIONAR / ELIMINAR FILA
       =============================== */

    $('#tabla_detalle_pedido tbody').on('click', 'tr', function () {
        $(this).addClass('fila-seleccionada').siblings().removeClass('fila-seleccionada');
    });

    $('#eliminar_producto').click(function () {
        let fila = $('#tabla_detalle_pedido tbody tr.fila-seleccionada');
        if (!fila.length) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠',
                titulo: 'Atención',
                mensaje: 'Debe seleccionar una fila.'
            });
            return;
        }
        fila.remove();
        filaCount = 0;
        $('#tabla_detalle_pedido tbody tr').each(function () {
            filaCount++;
            $(this).find('td:first').text(filaCount);
        });

        calcularTotalPedido();
    });


    $(".ordenpedidoprincipal").on('click', '.ver-detalle-pedido', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();

        let data = {
            _token: _token,
            orden_pedido_id: orden_pedido_id,
        };

        // Mostrar cargando
        abrircargando();

        $.ajax({
            type: "POST",
            url: carpeta + "/ver_detalle_orden_pedido",
            data: data,
            success: function (resp) {
                cerrarcargando();
                // Insertar contenido en el contenedor del tab
                $("#detalle-pedido-container").html(resp);

                // Mostrar el tab y activarlo
                $("#tab-detalle-pedido").show();
                $('.nav-tabs a[href="#detallepedido"]').tab('show');
            },
            error: function (xhr) {
                cerrarcargando();
                modalBonito({
                    tipo: 'error',
                    icono: '❌',
                    titulo: 'Error',
                    mensaje: 'No se pudo obtener el detalle del pedido.'
                });
            }
        });
    });

    /* ===============================
       BOTÓN EDITAR PEDIDO
       =============================== */
    $(".ordenpedidoprincipal").on('click', '.editar-pedido', function () {
        let id_pedido = $(this).data('id');
        let estado = $(this).data('estado');

        // SOLO PERMITIR EDITAR CUANDO ESTADO SEA ETM0000000000001
        if (estado !== 'ETM0000000000001') {
            modalBonito({
                tipo: 'warn',
                icono: '🚫',
                titulo: 'No se puede editar',
                mensaje: 'Este pedido no se encuentra en un estado que permita modificaciones.'
            });
            return;
        }

        abrircargando();

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-pedido-editar",
            data: {
                _token: $('#token').val(),
                id_pedido: id_pedido
            },
            success: function (resp) {
                cerrarcargando();

                if (resp.pedido) {
                    let p = resp.pedido;

                    // Llenar campos cabecera
                    $('#orden_pedido_id').val(p.ID_PEDIDO);
                    $('#id_pedido').val(p.ID_PEDIDO);
                    $('#nro_pedido').val(p.ID_PEDIDO); // O el folio si existe
                    $('#fec_pedido').val(p.FEC_PEDIDO ? p.FEC_PEDIDO.substring(0, 10) : "");
                    $('#cod_anio').val(p.COD_ANIO).trigger('change');
                    $('#cod_periodo').val(p.COD_PERIODO).trigger('change');
                    $('#cod_trabajador_autoriza').val(p.COD_TRABAJADOR_AUTORIZA).trigger('change');
                    $('#cod_trabajador_aprueba_ger').val(p.COD_TRABAJADOR_APRUEBA_GER).trigger('change');
                    $('#cod_trabajador_aprueba_adm').val(p.COD_TRABAJADOR_APRUEBA_ADM).trigger('change');
                    $('#cod_tipo_pedido').val(p.COD_TIPO_PEDIDO).trigger('change');
                    $('#cod_centro').val(p.COD_CENTRO).trigger('change');
                    $('#txt_glosa').val(p.TXT_GLOSA);
                    $('#cod_estado').val(p.COD_ESTADO);
                    if ($('#txt_trabajador_confirma').length) {
                        $('#txt_trabajador_confirma').val(p.TXT_TRABAJADOR_AUTORIZA_MAN || p.TXT_TRABAJADOR_CONFIRMA || '');
                    }
                    if ($('#cod_trabajador_confirma').length) {
                        $('#cod_trabajador_confirma').val(p.COD_TRABAJADOR_AUTORIZA_MAN || p.COD_TRABAJADOR_CONFIRMA || '');
                    }

                    // Limpiar tabla detalle
                    let tbody = $('#tabla_detalle_pedido tbody');
                    tbody.empty();
                    filaCount = 0; // 👈 Reiniciamos contador para que siga la secuencia

                    // Llenar tabla detalle
                    if (resp.detalle && resp.detalle.length > 0) {
                        resp.detalle.forEach((det, index) => {
                            filaCount++; // 👈 Sincronizamos el contador global

                            let precio = parseFloat(det.PRECIO || 0);
                            let cantidad = parseFloat(det.CANTIDAD || 0);
                            let subtotal = (precio * cantidad).toFixed(2);

                            tbody.append(`
                                <tr class="fila-detalle-pedido-tabla" style="cursor: pointer;">
                                    <td class="text-center">${filaCount}</td>
                                    <td class="text-center font-bold">${det.COD_PRODUCTO}</td>
                                    <td>${det.NOM_PRODUCTO}</td>
                                    <td class="text-center">${det.IND_MATERIAL_SERVICIO === 'S' ? 'SERVICIO' : 'MATERIAL'}</td>
                                    <td class="text-center">${det.NOM_CATEGORIA}</td>
                                    <td class="text-center">
                                        <input type="number" 
                                               class="form-control input-sm text-center edit-cantidad-pedido" 
                                               value="${parseInt(det.CANTIDAD)}" 
                                               min="1" 
                                               style="width: 70px; margin: 0 auto; font-weight: bold;">
                                    </td>
                                    <td class="text-center col-precio">S/ ${precio.toFixed(2)}</td>
                                    <td class="text-center font-bold subtotal">S/ ${subtotal}</td>
                                    <td class="text-muted small">${det.TXT_OBSERVACION || '-'}</td>
                                    <td style="display:none;">${det.COD_CATEGORIA}</td>
                                </tr>
                            `);
                        });
                    }

                    calcularTotalPedido();

                    // Cambiar a la pestaña de registro
                    $('a[href="#crearpedido"]').tab('show');

                    if (resp.archivo) {
                        $('#formFile').removeAttr('required');
                        $('#enlace_archivo_cargado')
                            .attr('href', carpeta + '/descargar-archivo-informe/' + resp.archivo.URL_ARCHIVO)
                            .text(resp.archivo.DESCRIPCION_ARCHIVO || resp.archivo.NOMBRE_ARCHIVO);
                        $('#contenedor_archivo_cargado').fadeIn();
                    } else {
                        $('#formFile').prop('required', true);
                        $('#contenedor_archivo_cargado').hide();
                    }

                    modalBonito({
                        tipo: 'success',
                        icono: '✏️',
                        titulo: 'Pedido cargado',
                        mensaje: 'Los datos del pedido <b>' + id_pedido + '</b> han sido cargados para su edición.'
                    });
                }
            },
            error: function (xhr) {
                cerrarcargando();
                let errorMsg = xhr.responseJSON?.message || xhr.responseText || 'Error desconocido';
                modalBonito({
                    tipo: 'error',
                    icono: '❌',
                    titulo: 'Error al cargar pedido',
                    mensaje: 'No se pudo cargar la información.<br><small>' + errorMsg + '</small>'
                });
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.ver-detalle-pedido-aut', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');

        var _token = $('#token').val();

        let data = {
            _token: _token,
            orden_pedido_id: orden_pedido_id,
        };

        // Mostrar tab y cargar contenido vía AJAX
        $('#tab-detalle-pedido-aut').fadeIn();
        abrircargando();

        $.ajax({
            type: 'POST',
            url: carpeta + "/ver_detalle_orden_pedido_aut",
            data: data,
            success: function (html) {
                cerrarcargando();
                $("#detalle-pedido-aut-container").html(html);
                $('.nav-tabs a[href="#detallepedidoaut"]').tab('show');
            },
            error: function (xhr) {
                cerrarcargando();
                modalBonito({
                    tipo: 'error',
                    icono: '❌',
                    titulo: 'Error',
                    mensaje: 'No se pudo cargar el detalle del pedido.'
                });
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.ver-detalle-pedido-ger', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();

        // Mostrar pestaña de detalle y activarla
        $('#tab-detalle-pedido-ger').show();
        $('.nav-tabs a[href="#detalle-pedido-ger"]').tab('show');

        // Loading state
        $("#detalle-pedido-ger-container").html('<div class="text-center" style="padding: 100px 0;"><i class="fa fa-spinner fa-spin fa-3x text-primary"></i><p class="mt-3 text-muted fw-bold">Cargando detalle del pedido...</p></div>');

        $.ajax({
            type: 'POST',
            url: carpeta + "/ver_detalle_orden_pedido_ger",
            data: {
                _token: _token,
                orden_pedido_id: orden_pedido_id
            },
            success: function (resp) {
                $("#detalle-pedido-ger-container").html(resp);
            },
            error: function () {
                $("#detalle-pedido-ger-container").html('<div class="alert alert-danger">Error al cargar el detalle.</div>');
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.ver-detalle-pedido-adm', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        var _token = $('#token').val();

        // Limpiar contenedor y mostrar loading
        $("#detalle-pedido-adm-container").html(`
            <div class="text-center py-5">
                <i class="fa fa-spinner fa-spin fa-3x mb-3 text-primary"></i>
                <p class="text-muted">Cargando detalles del pedido...</p>
            </div>
        `);

        // Mostrar pestaña de detalle y activarla
        $('#tab-detalle-pedido-adm').show();
        $('.nav-tabs a[href="#detallepedidoadm"]').tab('show');

        // Scroll suave hacia arriba
        $('html, body').animate({ scrollTop: 0 }, 'slow');

        $.ajax({
            type: 'POST',
            url: carpeta + "/ver_detalle_orden_pedido_adm",
            data: {
                _token: _token,
                orden_pedido_id: orden_pedido_id,
            },
            success: function (html) {
                $("#detalle-pedido-adm-container").html(html);
            },
            error: function (xhr) {
                $('#tab-detalle-pedido-adm').hide();
                $('.nav-tabs a[href="#ordenpedidoadm"]').tab('show');
                modalBonito({
                    tipo: 'error',
                    titulo: 'Error',
                    mensaje: 'No se pudo cargar el detalle del pedido.'
                });
            }
        });
    });

    // GUARDAR CANTIDADES EDITADAS EN EL DETALLE
    $(".ordenpedidoprincipal").on('click', '.btn-editar-cantidades-aut', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let cantidades = [];

        // Recolectar todas las cantidades de los inputs
        $(".input-cantidad-editar").each(function () {
            cantidades.push({
                cod_producto: $(this).data('prod'),
                cantidad: $(this).val()
            });
        });

        modalBonito({
            tipo: 'info',
            icono: '📝',
            titulo: 'Guardar Cambios',
            mensaje: '¿Está seguro de actualizar las cantidades de este pedido?',
            confirmar: true,
            onConfirm: function () {
                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/guardar_editar_detalle_pedido_aut',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id,
                        cantidades: cantidades
                    },
                    success: function (resp) {
                        cerrarcargando();
                        if (resp.success) {
                            modalBonito({
                                tipo: 'success',
                                icono: '✔',
                                titulo: 'Éxito',
                                mensaje: resp.mensaje
                            });
                            // Cerrar modal
                            $.fn.niftyModal('close');
                        } else {
                            modalBonito({
                                tipo: 'error',
                                icono: '❌',
                                titulo: 'Error',
                                mensaje: resp.mensaje
                            });
                        }
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            titulo: 'Error',
                            mensaje: 'Ocurrió un error al intentar guardar.'
                        });
                    }
                });
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.btn-editar-cantidades-ger', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let cantidades = [];

        // Recolectar todas las cantidades de los inputs
        $(".input-cantidad-editar").each(function () {
            cantidades.push({
                cod_producto: $(this).data('prod'),
                cantidad: $(this).val()
            });
        });

        modalBonito({
            tipo: 'info',
            icono: '📝',
            titulo: 'Guardar Cambios',
            mensaje: '¿Está seguro de actualizar las cantidades de este pedido?',
            confirmar: true,
            onConfirm: function () {
                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/guardar_editar_detalle_pedido_ger',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id,
                        cantidades: cantidades
                    },
                    success: function (resp) {
                        cerrarcargando();
                        if (resp.success) {
                            modalBonito({
                                tipo: 'success',
                                icono: '✔',
                                titulo: 'Éxito',
                                mensaje: resp.mensaje
                            });
                        } else {
                            modalBonito({
                                tipo: 'error',
                                icono: '❌',
                                titulo: 'Error',
                                mensaje: resp.mensaje
                            });
                        }
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            titulo: 'Error',
                            mensaje: 'Ocurrió un error al intentar guardar.'
                        });
                    }
                });
            }
        });
    });

    // RECHAZAR PEDIDO GER
    $(".ordenpedidoprincipal").on('click', '.rechazar-pedido-ger', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();

        modalBonito({
            tipo: 'error',
            icono: '❌',
            titulo: 'Rechazar Orden',
            mensaje: '¿Está seguro de <b>rechazar</b> esta Orden de Pedido?<br><br>' +
                '<div class="form-group">' +
                '<label style="color:#d9534f;font-weight:700;">Motivo del rechazo (GERENCIA):</label>' +
                '<textarea id="motivo_rechazo_ger" class="form-control" rows="3" placeholder="Escriba aquí el motivo..." style="border:1px solid #d9534f;"></textarea>' +
                '</div>',
            confirmar: true,
            onConfirm: function () {
                let motivo = $('#motivo_rechazo_ger').val();
                if (!motivo || motivo.trim() === "") {
                    alerterrorajax("Debe ingresar un motivo de rechazo.");
                    return false;
                }

                abrircargando();
                $.ajax({
                    type: 'POST',
                    url: carpeta + '/rechazar_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id,
                        motivo: motivo
                    },
                    success: function (resp) {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden rechazada',
                            mensaje: 'La Orden de Pedido fue rechazada correctamente.'
                        });
                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            titulo: 'Error',
                            mensaje: 'No se pudo rechazar la orden.'
                        });
                    }
                });
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.btn-editar-cantidades-adm', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let cantidades = [];

        // Recolectar todas las cantidades de los inputs
        $(".input-cantidad-editar").each(function () {
            cantidades.push({
                cod_producto: $(this).data('prod'),
                cantidad: $(this).val()
            });
        });

        modalBonito({
            tipo: 'info',
            icono: '📝',
            titulo: 'Guardar Cambios',
            mensaje: '¿Está seguro de actualizar las cantidades de este pedido?',
            confirmar: true,
            onConfirm: function () {
                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/guardar_editar_detalle_pedido_adm',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id,
                        cantidades: cantidades
                    },
                    success: function (resp) {
                        cerrarcargando();
                        if (resp.success) {
                            modalBonito({
                                tipo: 'success',
                                icono: '✔',
                                titulo: 'Éxito',
                                mensaje: resp.mensaje
                            });
                            // Cerrar modal
                            $.fn.niftyModal('close');
                        } else {
                            modalBonito({
                                tipo: 'error',
                                icono: '❌',
                                titulo: 'Error',
                                mensaje: resp.mensaje
                            });
                        }
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            titulo: 'Error',
                            mensaje: 'Ocurrió un error al intentar guardar.'
                        });
                    }
                });
            }
        });
    });


    $('#cod_producto').on('change', function () {
        let option = $(this).find(':selected');
        let unidad = option.data('unidad') || '';
        let ind_material_servicio = option.data('indmaterialservicio') || '';

        $('#unidad').val(unidad);

        if (ind_material_servicio === 'S') {
            $('#cantidad').val(1).prop('disabled', true);
        } else {
            $('#cantidad').val('').prop('disabled', false);
        }
    });


    $(".ordenpedidoprincipal").on('click', '.emitir-pedido', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let boton = $(this);

        modalBonito({
            tipo: 'info',
            icono: '✅',
            titulo: 'Emitir Orden',
            mensaje: '¿Está seguro de <b>emitir</b> esta Orden de Pedido?',
            confirmar: true,
            onConfirm: function () {

                // Desactivar botón para evitar doble clic
                boton.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-2"></i> EMITIENDO...');

                abrircargando("<div class='texto'>Emitiendo Pedido...<br>Espere un momento por favor</div>");

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/emitir_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id
                    },
                    success: function (resp) {

                        cerrarcargando();

                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden emitida',
                            mensaje: 'La Orden de Pedido fue emitida correctamente.'

                        });

                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        // Re-activar botón en caso de error
                        boton.prop('disabled', false).html('<i class="fa fa-check-circle me-2"></i> EMITIR PEDIDO');

                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'No se pudo emitir la orden.'
                        });
                    }
                });
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.anular-pedido', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let boton = $(this);

        modalBonito({
            tipo: 'error',
            icono: '❌',
            titulo: 'Anular Orden',
            mensaje: '¿Está seguro de <b>anular</b> esta Orden de Pedido?',
            confirmar: true,
            onConfirm: function () {

                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/anular_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id
                    },
                    success: function (resp) {

                        cerrarcargando();

                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden anulada',
                            mensaje: 'La Orden de Pedido fue anulada correctamente.'

                        });

                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'No se pudo anulada la orden.'
                        });
                    }
                });
            }
        });
    });


    $(".ordenpedidoprincipal").on('click', '.autorizar-pedido', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let boton = $(this);

        modalBonito({
            tipo: 'info',
            icono: '✅',
            titulo: 'Autorizar Orden',
            mensaje: '¿Está seguro de <b>autorizar</b> esta Orden de Pedido?',
            confirmar: true,
            onConfirm: function () {

                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/autorizar_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id
                    },
                    success: function (resp) {

                        cerrarcargando();

                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden autorizada',
                            mensaje: 'La Orden de Pedido fue autorizada correctamente.'

                        });

                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'No se pudo aprobar la orden.'
                        });
                    }
                });
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.rechazar-pedido', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let boton = $(this);

        modalBonito({
            tipo: 'error',
            icono: '❌',
            titulo: 'Rechazar Orden',
            mensaje: '¿Está seguro de <b>rechazar</b> esta Orden de Pedido?<br><br>' +
                '<div class="form-group">' +
                '<label style="color:#d9534f;font-weight:700;">Motivo del rechazo:</label>' +
                '<textarea id="motivo_rechazo" class="form-control" rows="3" placeholder="Escriba aquí el motivo por el cual rechaza el pedido..." style="border:1px solid #d9534f;"></textarea>' +
                '</div>',
            confirmar: true,
            onConfirm: function () {

                let motivo = $('#motivo_rechazo').val();
                if (!motivo || motivo.trim() === "") {
                    alerterrorajax("Debe ingresar un motivo de rechazo.");
                    return false;
                }

                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/rechazar_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id,
                        motivo: motivo
                    },
                    success: function (resp) {

                        cerrarcargando();

                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden rechazada',
                            mensaje: 'La Orden de Pedido fue rechazada correctamente.'

                        });

                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'No se pudo rechazar la orden.'
                        });
                    }
                });
            }
        });
    });

    $(".ordenpedidoprincipal").on('click', '.aprobar-pedido-ger', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();
        let boton = $(this);

        modalBonito({
            tipo: 'info',
            icono: '✅',
            titulo: 'Aprobar Orden',
            mensaje: '¿Está seguro de <b>aprobar</b> esta Orden de Pedido?',
            confirmar: true,
            onConfirm: function () {

                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/ap_ger_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id
                    },
                    success: function (resp) {

                        cerrarcargando();

                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden aprobada',
                            mensaje: 'La Orden de Pedido fue aprobada correctamente.'

                        });

                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'No se pudo aprobar la orden.'
                        });
                    }
                });
            }
        });
    });


    // APROBAR PEDIDO ADM
    $(".ordenpedidoprincipal").on('click', '.aprobar-pedido-adm', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();

        modalBonito({
            tipo: 'info',
            icono: '✅',
            titulo: 'Aprobar Orden',
            mensaje: '¿Está seguro de <b>aprobar</b> esta Orden de Pedido?<br><br>' +
                '<div class="form-group text-start" style="text-align: left;">' +
                '<label style="color:#00b09b;font-weight:700;">Glosa de Aprobación (JEFE COMPRAS / GERENCIA ADM) (Opcional):</label>' +
                '<textarea id="txt_glosa_aprobacion" class="form-control" rows="3" placeholder="Escriba aquí la glosa..." style="border:1px solid #00b09b;"></textarea>' +
                '</div>',
            confirmar: true,
            onConfirm: function () {
                let glosa = $('#txt_glosa_aprobacion').val();
                abrircargando();
                $.ajax({
                    type: 'POST',
                    url: carpeta + '/ap_adm_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id,
                        glosa: glosa
                    },
                    success: function (resp) {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden aprobada',
                            mensaje: 'La Orden de Pedido fue aprobada correctamente.'
                        });
                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'No se pudo aprobar la orden.'
                        });
                    }
                });
            }
        });
    });

    // RECHAZAR PEDIDO ADM
    $(".ordenpedidoprincipal").on('click', '.rechazar-pedido-adm', function (e) {
        e.preventDefault();

        let orden_pedido_id = $(this).data('id');
        let _token = $('#token').val();

        modalBonito({
            tipo: 'error',
            icono: '❌',
            titulo: 'Rechazar Orden',
            mensaje: '¿Está seguro de <b>rechazar</b> esta Orden de Pedido?<br><br>' +
                '<div class="form-group">' +
                '<label style="color:#d9534f;font-weight:700;">Motivo del rechazo (ADM):</label>' +
                '<textarea id="motivo_rechazo_adm" class="form-control" rows="3" placeholder="Escriba aquí el motivo..." style="border:1px solid #d9534f;"></textarea>' +
                '</div>',
            confirmar: true,
            onConfirm: function () {
                let motivo = $('#motivo_rechazo_adm').val();
                if (!motivo || motivo.trim() === "") {
                    alerterrorajax("Debe ingresar un motivo de rechazo.");
                    return false;
                }

                abrircargando();
                $.ajax({
                    type: 'POST',
                    url: carpeta + '/rechazar_orden_pedido',
                    data: {
                        _token: _token,
                        orden_pedido_id: orden_pedido_id,
                        motivo: motivo
                    },
                    success: function (resp) {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'success',
                            icono: '✔',
                            titulo: 'Orden rechazada',
                            mensaje: 'La Orden de Pedido fue rechazada correctamente.'
                        });
                        setTimeout(function () {
                            location.reload();
                        }, 1500);
                    },
                    error: function () {
                        cerrarcargando();
                        modalBonito({
                            tipo: 'error',
                            titulo: 'Error',
                            mensaje: 'No se pudo rechazar la orden.'
                        });
                    }
                });
            }
        });
    });

    $(document).on('click', '.buscardocumento', function (event) {
        event.preventDefault();

        var fecha_inicio = $('#fecha_inicio').val();
        var fecha_fin = $('#fecha_fin').val();
        var empresa_id = $('#empresa_id').val();   // ✅ usar misma variable
        var centro_pedido = $('#centro_pedido').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        if ($.trim(fecha_inicio) === '') {
            alerterrorajax("Seleccione una fecha inicio.");
            return false;
        }
        if ($.trim(fecha_fin) === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        var data = {
            _token: _token,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
            empresa_id: empresa_id,       // ✅ corregido
            centro_pedido: centro_pedido,
            idopcion: idopcion
        };

        ajax_normal(data, "/ajax-buscar-documento-op");
    });

    $(document).on('click', '.buscarpedidoresumen', function (event) {
        event.preventDefault();

        var fecha_inicio = $('#fecha_inicio').val();
        var fecha_fin = $('#fecha_fin').val();
        var empresa_id = $('#empresa_id').val();   // ✅ usar misma variable
        var centro_pedido = $('#centro_pedido').val();
        var area = $('#area').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        if ($.trim(fecha_inicio) === '') {
            alerterrorajax("Seleccione una fecha inicio.");
            return false;
        }
        if ($.trim(fecha_fin) === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        var data = {
            _token: _token,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
            empresa_id: empresa_id,       // ✅ corregido
            centro_pedido: centro_pedido,
            area: area,
            idopcion: idopcion
        };

        ajax_normal(data, "/ajax-buscar-resumen-op");
    });

    $(document).on('click', '.ver-detalle-pedido-res', function (event) {
        event.preventDefault();
        var id_pedido = $(this).data('id');
        var _token = $('#token').val();

        abrircargando();

        $.ajax({
            type: 'POST',
            url: carpeta + '/ver_detalle_orden_pedido',
            data: {
                _token: _token,
                orden_pedido_id: id_pedido,
                es_resumen: 1
            },
            success: function (data) {
                cerrarcargando();
                $("#detalle-pedido-container").html(data);

                // Ocultar botones de acción de edición si estamos en el resumen
                $("#detalle-pedido-container").find(".editar-pedido, .emitir-pedido, .anular-pedido").hide();

                $("#tab-detalle-pedido").show();
                $('.nav-tabs a[href="#detallepedido"]').tab('show');
            },
            error: function (data) {
                cerrarcargando();
                alerterrorajax("Error al cargar el detalle.");
            }
        });
    });

    $(document).on('change', '#anio_pedido', function () {
        let anio_pedido = $(this).val();
        let $mesSelect = $('#mes_pedido');
        let _token = $('#token').val();

        $mesSelect.html('<option value="">Cargando...</option>');

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-obtener-meses-anio-consolidado',
            data: {
                _token: _token,
                anio_pedido: anio_pedido
            },
            success: function (res) {
                let options = '<option value="">Seleccione Mes</option>';
                if (res && res.meses) {
                    $.each(res.meses, function (cod_periodo, txt_nombre) {
                        options += '<option value="' + cod_periodo + '">' + txt_nombre + '</option>';
                    });
                }
                $mesSelect.html(options).trigger('change');
            },
            error: function () {
                $mesSelect.html('<option value="">Seleccione Mes</option>').trigger('change');
            }
        });
    });

    $(document).on('click', '.buscarpedidoconsolidado', function (event) {
        event.preventDefault();

        var empresa_id = $('#empresa_id').val();
        var centro_id = $('#centro_id').val();
        var mes_pedido = $('#mes_pedido').val();
        var anio_pedido = $('#anio_pedido').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        if ($.trim(centro_id) === '') {
            modalBonito({
                tipo: 'warning',
                icono: '⚠️',
                titulo: 'Filtro requerido',
                mensaje: 'Por favor, seleccione un <b>Centro</b>.'
            });
            return false;
        }

        if ($.trim(mes_pedido) === '') {
            modalBonito({
                tipo: 'warning',
                icono: '⚠️',
                titulo: 'Filtro requerido',
                mensaje: 'Por favor, seleccione un <b>Mes</b>.'
            });
            return false;
        }
        if ($.trim(anio_pedido) === '') {
            modalBonito({
                tipo: 'warning',
                icono: '⚠️',
                titulo: 'Filtro requerido',
                mensaje: 'Por favor, seleccione un <b>Año</b>.'
            });
            return false;
        }

        var data = {
            _token: _token,
            empresa_id: empresa_id,
            centro_id: centro_id,
            mes_pedido: mes_pedido,
            anio_pedido: anio_pedido,
            idopcion: idopcion
        };

        ajax_normal(data, "/ajax-buscar-consolidado-op");

        // NUEVO: Buscar consolidados ya generados
        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-buscar-consolidado-generado',
            data: data,
            success: function (resp) {
                $('#bodyConsolidadoGenerado').html(resp);
            },
            error: function (e) {
                console.error("Error al buscar consolidados generados:", e);
                $('#bodyConsolidadoGenerado').html('<tr><td colspan="4" class="text-center text-danger">Error al cargar la lista.</td></tr>');
            }
        });
    });

    $(document).on('click', '.buscarpedidoconsolidadogeneral', function (event) {
        event.preventDefault();

        var empresa_id = $('#empresa_id').val();
        var mes_pedido = $('#mes_pedido').val();
        var anio_pedido = $('#anio_pedido').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        if ($.trim(mes_pedido) === '') {
            modalBonito({
                tipo: 'warning',
                icono: '⚠️',
                titulo: 'Filtro requerido',
                mensaje: 'Por favor, seleccione un <b>Mes</b>.'
            });
            return false;
        }
        if ($.trim(anio_pedido) === '') {
            modalBonito({
                tipo: 'warning',
                icono: '⚠️',
                titulo: 'Filtro requerido',
                mensaje: 'Por favor, seleccione un <b>Año</b>.'
            });
            return false;
        }

        var data = {
            _token: _token,
            empresa_id: empresa_id,
            mes_pedido: mes_pedido,
            anio_pedido: anio_pedido,
            idopcion: idopcion
        };

        ajax_normal(data, "/ajax-buscar-consolidado-general-op");

    });

    $(".ordenpedido").on('click', '#descargarcomprobantemasivoexcelop', function () {

        var fecha_inicio = $('#fecha_inicio').val();
        var fecha_fin = $('#fecha_fin').val();
        var empresa_id = $('#empresa_id').val();
        var centro_pedido = $('#centro_pedido').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        //validacioones
        if (fecha_inicio == '') {
            alerterrorajax("Seleccione una fecha inicio.");
            return false;
        }
        if (fecha_fin == '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        href = $(this).attr('data-href') + '/' + fecha_inicio + '/' + fecha_fin + '/' + empresa_id + '/' + centro_pedido + '/' + idopcion;
        $(this).prop('href', href);
        return true;
    });

    $(".ordenpedido").on('click', '#descargarresumenmasivoexcelop', function () {

        var fecha_inicio = $('#fecha_inicio').val();
        var fecha_fin = $('#fecha_fin').val();
        var empresa_id = $('#empresa_id').val();
        var centro_pedido = $('#centro_pedido').val();
        var area = $('#area').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        //validacioones
        if (fecha_inicio == '') {
            alerterrorajax("Seleccione una fecha inicio.");
            return false;
        }
        if (fecha_fin == '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        href = $(this).attr('data-href') + '/' + fecha_inicio + '/' + fecha_fin + '/' + empresa_id + '/' + centro_pedido + '/' + area + '/' + idopcion;
        $(this).prop('href', href);
        return true;
    });

    $(".ordenpedido").on('click', '#descargarpedidomasivoexcelop', function () {

        var fecha_inicio = $('#fecha_inicio').val();
        var fecha_fin = $('#fecha_fin').val();
        var empresa_id = $('#empresa_id').val();
        var centro_pedido = $('#centro_pedido').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        //validacioones
        if (fecha_inicio == '') {
            alerterrorajax("Seleccione una fecha inicio.");
            return false;
        }
        if (fecha_fin == '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        href = $(this).attr('data-href') + '/' + fecha_inicio + '/' + fecha_fin + '/' + empresa_id + '/' + centro_pedido + '/' + idopcion;
        $(this).prop('href', href);
        return true;
    });


    // Variable para almacenar los productos consolidados y persistirlos para el guardado
    let productosConsolidados = {};

    // Función para recalcular el consolidado automáticamente (Compatible con DataTables)
    const recalcularConsolidado = function () {
        productosConsolidados = {};

        if (typeof window.pedidosData === 'undefined' || !window.pedidosData) {
            return;
        }

        // Usar la API de DataTable para obtener TODOS los checkboxes seleccionados inclusive fuera de la vista
        let table = $('#tablaconsolidadopedido').DataTable();
        let checkboxesSeleccionados = table.$('.pedido_seleccionado:checked');

        checkboxesSeleccionados.each(function () {
            let idPedido = $(this).val();
            let detalles = window.pedidosData[idPedido];

            if (detalles) {
                detalles.forEach(item => {
                    let key = item.COD_PRODUCTO + '-' + item.COD_CENTRO + '-' + item.COD_PERIODO;
                    if (!productosConsolidados[key]) {
                        productosConsolidados[key] = {
                            COD_PRODUCTO: item.COD_PRODUCTO,
                            PRODUCTO: item.NOM_PRODUCTO,
                            CANTIDAD: 0,
                            COD_MEDIDA: item.COD_UNIDAD,
                            MEDIDA: item.NOM_CATEGORIA,
                            COD_FAMILIA: item.COD_FAMILIA,
                            FAMILIA: item.NOM_CATEGORIA_FAMILIA,
                            STOCK: item.STOCK,
                            CAN_STOCK_RESERVADO: item.CAN_STOCK_RESERVADO,
                            COD_CENTRO: item.COD_CENTRO
                        };
                    }
                    productosConsolidados[key].CANTIDAD += parseFloat(item.CANTIDAD);
                });
            }
        });

        // Mostrar/Ocultar contenedor principal del consolidado
        if (Object.keys(productosConsolidados).length > 0) {
            $('#contenedor-lista-consolidado').slideDown();
        } else {
            $('#contenedor-lista-consolidado').slideUp();
        }

        // Pintar tabla consolidada
        let tbody = $('#tablaConsolidado tbody');
        tbody.empty();
        $('#contenedor-detalle-producto-consolidado-general').hide();

        window.detallesPorProducto = {};

        Object.values(productosConsolidados).forEach(producto => {
            let diferencia = (parseFloat(producto.CANTIDAD) - parseFloat(producto.STOCK) + parseFloat(producto.CAN_STOCK_RESERVADO)).toFixed(2);

            window.detallesPorProducto[producto.COD_PRODUCTO] = {
                nombre: producto.PRODUCTO,
                pedidos: []
            };

            // Volver a usar la API para recolectar detalles por producto
            checkboxesSeleccionados.each(function () {
                let idPedido = $(this).val();
                let detalles = window.pedidosData[idPedido];
                if (detalles) {
                    detalles.forEach(item => {
                        if (item.COD_PRODUCTO === producto.COD_PRODUCTO) {
                            window.detallesPorProducto[producto.COD_PRODUCTO].pedidos.push({
                                fecha: item.FEC_PEDIDO,
                                pedido: item.ID_PEDIDO,
                                area: item.TXT_AREA,
                                glosa: item.TXT_OBSERVACION_DETALLE,
                                cantidad: item.CANTIDAD
                            });
                        }
                    });
                }
            });

            tbody.append(`
                <tr class="fila-producto" data-id="${producto.COD_PRODUCTO}">
                    <td>${producto.COD_PRODUCTO}</td>
                    <td>${producto.PRODUCTO}</td>
                    <td>${producto.MEDIDA}</td>
                    <td>${producto.CANTIDAD.toFixed(2)}</td>
                    <td>${producto.STOCK}</td>
                    <td>${producto.CAN_STOCK_RESERVADO}</td>
                    <td>${diferencia}</td>
                    <td>${producto.FAMILIA}</td>
                </tr>
            `);
        });
    };

    // Checkbox "Seleccionar todo" (Integración con DataTables)
    $(document).on('change', '#checkAll', function () {
        let isChecked = $(this).is(':checked');
        let table = $('#tablaconsolidadopedido').DataTable();

        // Seleccionar/Deseleccionar en todas las páginas procesadas por DataTable
        let rows = table.rows({ 'search': 'applied' }).nodes();
        $('input.pedido_seleccionado', rows).prop('checked', isChecked);

        recalcularConsolidado();
    });

    // Evento al cambiar selección individual
    $(document).on('change', '.pedido_seleccionado', function () {
        let table = $('#tablaconsolidadopedido').DataTable();
        let total = table.$('.pedido_seleccionado').length;
        let checked = table.$('.pedido_seleccionado:checked').length;

        // Si están todos marcados, marcar el general. Si falta alguno (o ninguno), desmarcar el general.
        $('#checkAll').prop('checked', (total === checked && total > 0));

        recalcularConsolidado();
    });

    // Evento Doble Clic en la fila del Consolidado
    $(document).on('dblclick', '.fila-producto', function () {
        let codProducto = $(this).data('id');
        let data = window.detallesPorProducto[codProducto];

        if (data) {
            // Actualizar título
            $('#titulo-producto-detalle-general').text(data.nombre);

            // Referencia a la tabla inferior
            let tbodyInferior = $('#tablaDetalleInferiorGeneral tbody');
            tbodyInferior.empty();

            // Mostrar el contenedor
            $('#contenedor-detalle-producto-consolidado-general').slideDown();

            // Scroll suave hacia el detalle
            $('html, body').animate({
                scrollTop: $("#contenedor-detalle-producto-consolidado-general").offset().top
            }, 800);

            data.pedidos.forEach(p => {
                tbodyInferior.append(`
                    <tr>
                        <td class="text-center">${p.fecha}</td>
                        <td class="text-center font-bold">${p.pedido}</td>
                        <td>${p.area}</td>
                        <td style="color: #334155; font-size: 13px; font-weight: 500;">${p.glosa}</td>
                        <td class="text-center font-bold" style="font-size: 1.1em;">
                            ${parseFloat(p.cantidad).toFixed(2)}
                        </td>
                    </tr>
                `);
            });
        }
    });
    // Botón Guardar Consolidado
    $(document).on('click', '.btn-guardar-consolidado', function (e) {
        e.preventDefault();

        let $boton = $(this);
        let pedidos_ids = [];

        let table = $('#tablaconsolidadopedido').DataTable();
        table.$('.pedido_seleccionado:checked').each(function () {
            pedidos_ids.push($(this).val());
        });

        if (pedidos_ids.length === 0) {
            modalBonito({
                tipo: 'warning',
                titulo: 'Advertencia',
                mensaje: 'Debe seleccionar al menos un pedido para guardar el consolidado.'
            });
            return;
        }

        modalBonito({
            tipo: 'info',
            icono: '📝',
            titulo: 'Confirmar Guardado',
            mensaje: '¿Está seguro de guardar el consolidado de los pedidos seleccionados?',
            confirmar: true,
            onConfirm: function () {

                // 🔒 Deshabilitamos botón
                $boton.prop('disabled', true);

                // 🔒 Abrimos loader global
                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/guardar_consolidado_pedido',
                    data: {
                        _token: $('#token').val(),
                        pedidos_ids: pedidos_ids,
                        productos: Object.values(productosConsolidados)
                    },

                    success: function (resp) {

                        debugger;
                        console.log(resp);

                        if (resp.success) {

                            modalBonito({
                                tipo: 'success',
                                titulo: 'Éxito',
                                mensaje: resp.mensaje
                            });

                            // ⏳ Dejamos el loader activo
                            // 🔄 Recargamos la página
                            setTimeout(function () {
                                location.reload();
                            }, 1200);

                        } else {

                            // ❌ Solo cerramos loader si hay error
                            cerrarcargando();
                            $boton.prop('disabled', false);

                            modalBonito({
                                tipo: 'error',
                                titulo: 'Error',
                                mensaje: resp.mensaje
                            });
                        }
                    },

                    error: function (resp) {
                        debugger;
                        cerrarcargando();
                        $boton.prop('disabled', false);

                        modalBonito({
                            tipo: 'error',
                            titulo: 'Error',
                            mensaje: 'Ocurrió un error al intentar guardar el consolidado.'
                        });
                    }
                });
            }
        });
    });

    let id_consolidado_seleccionado = '';

    $(document).on('click dblclick', '.fila-consolidado-generado', function () {
        $('.fila-consolidado-generado').removeClass('background-fila-activa');
        $(this).addClass('background-fila-activa');

        id_consolidado_seleccionado = $(this).data('consolidado');

        buscarDetalleConsolidado();
    });


    function buscarDetalleConsolidado() {
        let familia_id = '';
        let _token = $('#token').val();

        // Solo buscar si ambos están presentes
        if (id_consolidado_seleccionado === '') {
            $('#lista-detalle-consolidado-container').html('');
            return;
        }

        abrircargando();

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-listar-detalle-consolidado-op',
            data: {
                _token: _token,
                id_consolidado: id_consolidado_seleccionado,
                familia_id: familia_id
            },
            success: function (html) {
                cerrarcargando();
                $('#lista-detalle-consolidado-container').html(html);
            },
            error: function (e) {
                cerrarcargando();
                console.error(e);
            }
        });
    }


    // Evento para GUARDAR las cantidades compradas editadas
    $(document).on('click', '#btn-guardar-detalle-consolidado-editado', function () {
        let detalles = [];
        let _token = $('#token').val();

        let validacion = true;
        let table = $('#tabla-detalle-consolidado').DataTable();
        table.rows().nodes().to$().each(function () {
            let cod_producto = $(this).data('id');
            let cantidad = $(this).find('.input-descontar').val();
            let ind_compra = $(this).find('.combo-compra').val();
            let cod_almacen = $(this).find('.combo-almacen').val();
            let nom_almacen = (cod_almacen !== '' && cod_almacen !== null) ? $(this).find('.combo-almacen option:selected').text() : null;

            let $selected = $(this).find('.combo-compra option:selected');
            let cod_centro_compra = $selected.data('codigo') || null;

            if (ind_compra === '' || ind_compra === null || cod_almacen === '' || cod_almacen === null) {
                validacion = false;
            }

            detalles.push({
                cod_producto: cod_producto,
                cantidad: cantidad,
                ind_compra: ind_compra,
                cod_centro_compra: cod_centro_compra,
                cod_almacen: cod_almacen,
                nom_almacen: nom_almacen
            });
        });

        if (!validacion) {
            modalBonito({
                tipo: 'error',
                icono: '❌',
                titulo: 'Selección requerida',
                mensaje: 'Debe seleccionar el lugar de COMPRA (LOCAL o SEDE) y el ALMACEN para todos los productos en la lista.'
            });
            return;
        }

        if (id_consolidado_seleccionado === '' || detalles.length === 0) {
            modalBonito({
                tipo: 'error',
                titulo: 'Error',
                mensaje: 'No hay datos para guardar.'
            });
            return;
        }

        abrircargando();

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-guardar-cantidad-comprada-op',
            data: {
                _token: _token,
                id_consolidado: id_consolidado_seleccionado,
                detalles: JSON.stringify(detalles)
            },
            success: function (res) {
                cerrarcargando();
                if (res.success) {
                    modalBonito({
                        tipo: 'success',
                        icono: '✔',
                        titulo: 'Éxito',
                        mensaje: res.mensaje
                    });
                    // Opcional: recargar el detalle para confirmar
                    buscarDetalleConsolidado();
                } else {
                    modalBonito({
                        tipo: 'error',
                        titulo: 'Error',
                        mensaje: res.mensaje
                    });
                }
            },
            error: function (e) {
                cerrarcargando();
                console.error(e);
                modalBonito({
                    tipo: 'error',
                    titulo: 'Error',
                    mensaje: 'Error en la petición al servidor.'
                });
            }
        });
    });

    // EVENTO PARA APROBAR EL CONSOLIDADO
    $(document).on('click', '#btn-aprobar-consolidado', function () {

        let _token = $('#token').val();
        let $boton = $(this);

        if (id_consolidado_seleccionado === '') {
            modalBonito({
                tipo: 'error',
                titulo: 'Error',
                mensaje: 'No hay un consolidado seleccionado.'
            });
            return;
        }

        let validacion = true;
        let detalles = [];
        let table = $('#tabla-detalle-consolidado').DataTable();
        table.rows().nodes().to$().each(function () {
            let cod_producto = $(this).data('id');
            let cantidad = $(this).find('.input-descontar').val().replace(/,/g, '');
            let ind_compra = $(this).find('.combo-compra').val();
            let cod_almacen = $(this).find('.combo-almacen').val();
            let nom_almacen = (cod_almacen !== '' && cod_almacen !== null) ? $(this).find('.combo-almacen option:selected').text() : null;

            let $selected = $(this).find('.combo-compra option:selected');
            let cod_centro_compra = $selected.data('codigo') || null;

            if (ind_compra === '' || ind_compra === null || cod_almacen === '' || cod_almacen === null) {
                validacion = false;
            }

            detalles.push({
                cod_producto: cod_producto,
                cantidad: cantidad,
                ind_compra: ind_compra,
                cod_centro_compra: cod_centro_compra,
                cod_almacen: cod_almacen,
                nom_almacen: nom_almacen
            });
        });

        if (!validacion) {
            modalBonito({
                tipo: 'error',
                icono: '❌',
                titulo: 'Campos Incompletos',
                mensaje: 'Debe seleccionar el lugar de <b>COMPRA (LOCAL o SEDE)</b> y el <b>ALMACEN</b> para todos los productos en la lista.'
            });
            return;
        }

        modalBonito({
            tipo: 'info',
            icono: '✅',
            titulo: 'Cerrar Consolidado',
            mensaje: '¿Está seguro de <b>cerrar</b> este consolidado?',
            confirmar: true,
            onConfirm: function () {

                // 🔒 Deshabilitamos botón para evitar doble click
                $boton.prop('disabled', true);

                // 🔒 Abrimos loader global (bloquea toda la UI)
                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/ajax-aprobar-consolidado-op',
                    data: {
                        _token: _token,
                        id_consolidado: id_consolidado_seleccionado,
                        detalles: JSON.stringify(detalles)
                    },

                    success: function (res) {

                        if (res.success) {

                            modalBonito({
                                tipo: 'success',
                                icono: '✔',
                                titulo: 'Éxito',
                                mensaje: res.mensaje
                            });

                            // ⏳ Dejamos el loader activo
                            // 🔄 Recargamos sin cerrar loader
                            setTimeout(function () {
                                location.reload();
                            }, 1200);

                        } else {

                            // ❌ Solo cerramos loader si hubo error
                            cerrarcargando();
                            $boton.prop('disabled', false);

                            modalBonito({
                                tipo: 'error',
                                icono: '❌',
                                titulo: 'Error',
                                mensaje: res.mensaje
                            });
                        }
                    },

                    error: function (e) {

                        cerrarcargando();
                        $boton.prop('disabled', false);

                        console.error(e);

                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: 'Error en la petición al servidor.'
                        });
                    }
                });
            }
        });
    });
    // Evento Doble Clic en el DETALLE del Consolidado Generado
    $(document).on('dblclick', '.fila-detalle-consolidado-generado', function () {
        let cod_producto = $(this).data('id');
        let nom_producto = $(this).data('nombre');

        // La data completa viene en el atributo data-detalle (parseada desde el XML/String del backend)
        // Ejemplo de formato esperado: "FECHA [FLD] PEDIDO [FLD] AREA [FLD] GLOSA [FLD] CANTIDAD [SEP] ..."
        let detalle_string = $(this).data('detalle');
        let _token = $('#token').val();

        // Actualizar título
        $('#titulo-producto-detalle').text(nom_producto);

        // Referencia a la tabla inferior
        let tbodyInferior = $('#tablaDetalleInferior tbody');
        tbodyInferior.empty();

        // Mostrar el contenedor
        $('#contenedor-detalle-producto-consolidado').slideDown();

        // Scroll suave hacia el detalle
        $('html, body').animate({
            scrollTop: $("#contenedor-detalle-producto-consolidado").offset().top
        }, 800);

        if (detalle_string) {
            let pedidos = detalle_string.split(' [SEP] ');

            if (pedidos.length > 0 && pedidos[0] !== "") {
                pedidos.forEach(p_str => {
                    // Separador: ' [FLD] '
                    let partes = p_str.split(' [FLD] ');

                    // Aseguramos que tenga las partes mínimas
                    if (partes.length >= 2) {
                        let fecha = partes[0] ? partes[0].trim() : '';
                        let id = partes[1] ? partes[1].trim() : '';
                        let area = partes[2] ? partes[2].trim() : '';
                        let glosa = partes[3] ? partes[3].trim() : '';
                        let cantidad = partes[4] ? partes[4].trim() : "0.00";
                        let multi_archivos = partes[5] ? partes[5].trim() : "";

                        // Limpieza de cantidad
                        cantidad = cantidad.replace(/[^0-9.]/g, '');
                        let cantFloat = parseFloat(cantidad);
                        if (isNaN(cantFloat)) cantFloat = 0.00;

                        // Procesar archivos
                        let htmlArchivos = '<span class="text-muted" style="font-size: 0.9em;">-</span>';
                        if (multi_archivos && multi_archivos !== "") {
                            let docs = multi_archivos.split(' [DOC] ').filter(d => d.trim() !== "");
                            let arrayDocs = [];

                            docs.forEach(doc_str => {
                                let subpartes = doc_str.split(' [URI] ');
                                let nom_doc = subpartes[0] ? subpartes[0].trim() : 'Archivo';
                                let uri_doc = subpartes[1] ? subpartes[1].trim() : '';
                                if (uri_doc !== "") {
                                    arrayDocs.push({ nombre: nom_doc, uri: uri_doc });
                                }
                            });
                            if (arrayDocs.length > 1) {
                                let listItems = '';
                                arrayDocs.forEach((d, idx) => {
                                    let b64 = btoa(d.uri);
                                    listItems += `
                                        <li>
                                            <a href="${carpeta}/descargar-archivo-informe/${b64}" target="_blank" style="padding: 8px 12px; font-size: 13px;">
                                                <i class="mdi mdi-download"></i> ${idx + 1}. ${d.nombre}
                                            </a>
                                        </li>
                                    `;
                                });

                                htmlArchivos = `
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-primary dropdown-toggle shadow-sm" 
                                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" 
                                                style="border-radius: 12px; padding: 2px 12px;">
                                            <i class="mdi mdi-download"></i> Archivos <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right" style="border-radius: 8px; border: 1px solid #ddd; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                            ${listItems}
                                        </ul>
                                    </div>
                                `;
                            } else if (arrayDocs.length === 1) {
                                let b64 = btoa(arrayDocs[0].uri);
                                htmlArchivos = `
                                    <a href="${carpeta}/descargar-archivo-informe/${b64}" 
                                       class="btn btn-xs btn-primary shadow-sm" 
                                       style="border-radius: 12px; padding: 2px 10px;"
                                       title="${arrayDocs[0].nombre}" target="_blank">
                                        <i class="mdi mdi-download"></i> Archivo
                                    </a>
                                `;
                            }
                        }

                        tbodyInferior.append(`
                            <tr>
                                <td class="text-center">${fecha}</td>
                                <td class="text-center font-bold">${id}</td>
                                <td>${area}</td>
                                <td style="font-size: 1.1em; font-weight: 500; color: #333;">${glosa}</td>
                                <td class="text-center">
                                    <input type="number" 
                                           class="form-control input-sm input-detalle-cantidad input-cantidad-moderno" 
                                           value="${cantFloat}" 
                                           step="0.01"
                                           min="0"
                                           style="width: 85px; margin: 0 auto; font-size: 1.1em;">
                                </td>
                                <td class="text-center">
                                    ${htmlArchivos}
                                </td>
                            </tr>
                        `);
                    }
                });
            } else {
                tbodyInferior.html('<tr><td colspan="5" class="text-center">No hay detalles disponibles.</td></tr>');
            }

        } else {
            // Carga AJAX si no hay data-detalle (fallback)
            if (!id_consolidado_seleccionado || !cod_producto) return;

            tbodyInferior.html('<tr><td colspan="5" class="text-center">Cargando...</td></tr>');

            $.ajax({
                type: 'POST',
                url: carpeta + '/ajax-detalle-producto-consolidado-generado',
                data: {
                    _token: _token,
                    id_consolidado: id_consolidado_seleccionado,
                    cod_producto: cod_producto
                },
                success: function (res) {
                    if (res.success) {
                        tbodyInferior.empty();
                        if (res.detalles.length > 0) {
                            res.detalles.forEach(p => {
                                // Formatear fecha si es necesario (moment o nativo)
                                // Asumiendo que viene en formato YYYY-MM-DD
                                let fecha = p.FEC_PEDIDO;

                                tbodyInferior.append(`
                                    <tr>
                                        <td class="text-center">${fecha}</td>
                                        <td class="text-center font-bold">${p.ID_PEDIDO}</td>
                                        <td>${p.TXT_AREA}</td>
                                        <td class="text-muted small">${p.TXT_GLOSA || ''}</td>
                                        <td class="text-center font-bold" style="font-size: 1.1em;">
                                            ${parseFloat(p.CANTIDAD).toFixed(2)}
                                        </td>
                                    </tr>
                                `);
                            });
                        } else {
                            tbodyInferior.html('<tr><td colspan="5" class="text-center">No se encontraron registros.</td></tr>');
                        }
                    } else {
                        tbodyInferior.html(`<tr><td colspan="5" class="text-center text-danger">${res.mensaje}</td></tr>`);
                    }
                },
                error: function () {
                    tbodyInferior.html('<tr><td colspan="5" class="text-center text-danger">Error al cargar datos del servidor.</td></tr>');
                }
            });
        }
    });

    /* ===============================
       CONSOLIDAR GENERAL
       =============================== */
    $(document).on('click', '.btn-consolidar-general', function (e) {
        e.preventDefault();

        let tbody = $('#tabla_detalle_consolidado_general tbody');
        tbody.empty();
        $('#contenedor-detalle-producto-consolidado').hide();

        let seleccionados = [];
        $('.consolidado_seleccionado:checked').each(function () {
            seleccionados.push($(this));
        });

        if (seleccionados.length === 0) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠️',
                titulo: 'Debe seleccionar',
                mensaje: 'Seleccione al menos un <b>consolidado</b> de la lista.'
            });
            return;
        }

        let totalDetalles = 0;
        let groupedProducts = {}; // 👈 AGREGADOR POR PRODUCTO

        seleccionados.forEach(function (chk) {
            let info = chk.data('detalle');

            if (typeof info === 'string') {
                try {
                    info = JSON.parse(info);
                } catch (e) {
                    console.error("Error parsing JSON", e);
                }
            }

            if (!Array.isArray(info)) {
                if (typeof info === 'object' && info !== null) info = Object.values(info);
                else info = [];
            }

            if (info && info.length > 0) {
                info.forEach(item => {
                    let key = item.COD_PRODUCTO;
                    if (!groupedProducts[key]) {
                        groupedProducts[key] = {
                            COD_PRODUCTO: item.COD_PRODUCTO,
                            NOM_PRODUCTO: item.NOM_PRODUCTO,
                            NOM_CATEGORIA_MEDIDA: item.NOM_CATEGORIA_MEDIDA || '',
                            NOM_CATEGORIA_FAMILIA: item.NOM_CATEGORIA_FAMILIA || '',
                            CANTIDAD: 0,
                            STOCK: 0,
                            RESERVADO: 0,
                            DIFERENCIA: 0,
                            DETALLE_POR_AREA: []
                        };
                    }

                    groupedProducts[key].CANTIDAD += parseFloat(item.CANTIDAD || 0);
                    groupedProducts[key].STOCK += parseFloat(item.STOCK || 0);
                    groupedProducts[key].RESERVADO += parseFloat(item.RESERVADO || 0);

                    if (item.DETALLE_POR_AREA) {
                        groupedProducts[key].DETALLE_POR_AREA.push(item.DETALLE_POR_AREA);
                    }
                    totalDetalles++;
                });
            }
        });

        // RENDERIZADO DE LAS FILAS AGRUPADAS
        Object.values(groupedProducts).forEach(item => {

            let sum_diff = item.CANTIDAD - item.STOCK + item.RESERVADO;
            let combinedDetalle = item.DETALLE_POR_AREA.join(' [SEP] ');

            tbody.append(`
                <tr class="fila-detalle-general" data-detalle-area="${combinedDetalle}" data-nombre="${item.NOM_PRODUCTO}">
                    <td>${item.COD_PRODUCTO}</td>
                    <td>${item.NOM_PRODUCTO}</td>
                    <td>${item.NOM_CATEGORIA_MEDIDA}</td>
                    <td class="text-center font-bold">${item.CANTIDAD.toFixed(2)}</td>
                    <td class="text-center">${item.STOCK.toFixed(2)}</td>
                    <td class="text-center">${item.RESERVADO.toFixed(2)}</td>
                    <td class="text-center">${sum_diff.toFixed(2)}</td>
                    <td>${item.NOM_CATEGORIA_FAMILIA}</td>
                </tr>
            `);
        });

        if (totalDetalles === 0) {
            tbody.append('<tr><td colspan="8" class="text-center">No se encontraron detalles.</td></tr>');
        }
    });

    /* ===============================
       DOBLE CLICK DETALLE GENERAL
       =============================== */
    $(document).on('dblclick', '.fila-detalle-general', function () {
        let detalle_string = $(this).data('detalle-area');
        let nom_producto = $(this).data('nombre');
        let tbodyInferior = $('#tablaDetalleInferior tbody');

        // Limpiar y preparar
        tbodyInferior.empty();
        $('#titulo-producto-detalle').text(nom_producto);
        $('#contenedor-detalle-producto-consolidado').slideDown();

        // Scroll suave hacia el detalle
        $('html, body').animate({
            scrollTop: $("#contenedor-detalle-producto-consolidado").offset().top
        }, 800);

        if (detalle_string) {
            // Separador de pedidos: ' [SEP] '
            let pedidos = detalle_string.split(' [SEP] ');

            if (pedidos.length > 0 && pedidos[0] !== "") {
                pedidos.forEach(p_str => {
                    // Separador de campos: ' [FLD] '
                    // Estructura esperada desde SQL:
                    // FECHA [FLD] ID_PEDIDO [FLD] AREA [FLD] GLOSA [FLD] CANTIDAD
                    let partes = p_str.split(' [FLD] ');

                    if (partes.length >= 2) {
                        let fecha = partes[0] ? partes[0].trim() : '';
                        let id = partes[1] ? partes[1].trim() : '';
                        let area = partes[2] ? partes[2].trim() : '';
                        let glosa = partes[3] ? partes[3].trim() : '-';
                        let cantidad = partes[4] ? partes[4].trim() : "0.00";
                        let centro = partes[5] ? partes[5].trim() : ''; // 🔥 Nuevo: Centro

                        // Limpieza de cantidad
                        let cantFloat = parseFloat(cantidad);
                        if (isNaN(cantFloat)) cantFloat = 0.00;

                        tbodyInferior.append(`
                            <tr>
                                <td class="text-center">${fecha}</td>
                                <td class="text-center font-bold">${id}</td>
                                <td class="text-center font-bold">${area}</td>
                                <td class="text-center font-bold">${centro}</td>
                                <td class="small">${glosa}</td>
                                <td class="text-center font-bold" style="font-size: 1.1em;">
                                    ${cantFloat.toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        })}
                                </td>
                            </tr>
                        `);
                    }
                });
            } else {
                tbodyInferior.html('<tr><td colspan="5" class="text-center">No hay detalles disponibles en la cadena.</td></tr>');
            }
        } else {
            tbodyInferior.html('<tr><td colspan="5" class="text-center">No hay detalles disponibles para este producto.</td></tr>');
        }
    });


    /* ===============================
       GUARDAR CONSOLIDADO GENERAL
       =============================== */
    $(".btn-guardar-consolidado-general").click(function (e) {
        e.preventDefault();

        let pedidos_ids = [];
        $('.consolidado_seleccionado:checked').each(function () {
            pedidos_ids.push($(this).val());
        });

        if (pedidos_ids.length === 0) {
            modalBonito({
                tipo: 'warn',
                icono: '⚠️',
                titulo: 'Debe seleccionar',
                mensaje: 'Seleccione al menos un <b>consolidado</b> para guardar.'
            });
            return;
        }

        modalBonito({
            tipo: 'info',
            icono: '💾',
            titulo: 'Guardar Consolidado General',
            mensaje: '¿Está seguro de generar el consolidado general con los ' + pedidos_ids.length + ' pedidos seleccionados?',
            confirmar: true,
            onConfirm: function () {
                abrircargando();
                $.ajax({
                    type: 'POST',
                    url: carpeta + '/guardar_consolidado_general', // Ahora es POST
                    data: {
                        _token: $('#token').val(),
                        pedidos_ids: pedidos_ids
                    },
                    success: function (resp) {
                        cerrarcargando();
                        if (resp.success) {
                            modalBonito({
                                tipo: 'success',
                                icono: '✔',
                                titulo: 'Éxito',
                                mensaje: resp.mensaje
                            });
                            setTimeout(function () {
                                location.reload();
                            }, 1500);
                        } else {
                            modalBonito({
                                tipo: 'error',
                                icono: '❌',
                                titulo: 'Error',
                                mensaje: resp.mensaje
                            });
                        }
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        let msg = 'Ocurrió un error al intentar guardar.';
                        if (xhr.responseJSON && xhr.responseJSON.mensaje) {
                            msg = xhr.responseJSON.mensaje;
                        }
                        modalBonito({
                            tipo: 'error',
                            icono: '❌',
                            titulo: 'Error',
                            mensaje: msg
                        });
                        console.error(xhr);
                    }
                });
            }
        });
    });

    /* ===============================
       CONSOLIDADO GENERAL - SELECCIÓN Y DETALLE
       =============================== */
    let id_consolidado_general_seleccionado = '';
    let familia_id_seleccionado = '';
    $(document).on('dblclick', '.fila-consolidado-general-terminado', function () {
        $('.fila-consolidado-general-terminado').removeClass('background-fila-activa');
        $(this).addClass('background-fila-activa');

        id_consolidado_general_seleccionado = $(this).data('consolidado-general');
        familia_id_seleccionado = $(this).attr('data-familia-cod'); //$(this).data('data-familia-cod');

        buscarDetalleConsolidadoGeneral();
    });

    function buscarDetalleConsolidadoGeneral() {
        let familia_id = familia_id_seleccionado;
        $('#familia_id').val(familia_id);

        let _token = $('#token').val();

        if (id_consolidado_general_seleccionado === '') {
            $('#lista-detalle-consolidado-general-container').html('');
            return;
        }

        abrircargando();

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-listar-detalle-consolidado-general-op',
            data: {
                _token: _token,
                id_consolidado_general: id_consolidado_general_seleccionado,
                familia_id: familia_id
            },
            success: function (html) {
                cerrarcargando();
                $('#lista-detalle-consolidado-general-container').html(html);
            },
            error: function (e) {
                cerrarcargando();
                console.error(e);
                modalBonito({
                    tipo: 'error',
                    icono: '❌',
                    titulo: 'Error',
                    mensaje: 'Error al cargar los detalles del consolidado general.'
                });
            }
        });
    }

    // Evento para GUARDAR las cantidades compradas editadas GENERAL
    $(document).on('click', '#btn-guardar-detalle-consolidado-editado-general', function () {
        let detalles = [];
        let _token = $('#token').val();

        $('.fila-detalle-consolidado-general').each(function () {
            let cod_producto = $(this).data('id');
            let cantidad = $(this).find('.can_comprar_cant').val();
            if (cod_producto) {
                detalles.push({
                    cod_producto: cod_producto,
                    cantidad: cantidad
                });
            }
        });

        if (id_consolidado_general_seleccionado === '' || detalles.length === 0) {
            modalBonito({
                tipo: 'error',
                titulo: 'Error',
                mensaje: 'No hay datos para guardar.'
            });
            return;
        }

        abrircargando();

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-guardar-cantidad-comprada-general-op',
            data: {
                _token: _token,
                id_consolidado_general: id_consolidado_general_seleccionado,
                detalles: JSON.stringify(detalles)
            },
            success: function (res) {
                cerrarcargando();
                debugger;
                if (res.success) {
                    modalBonito({
                        tipo: 'success',
                        icono: '✔',
                        titulo: 'Éxito',
                        mensaje: res.mensaje
                    });
                    buscarDetalleConsolidadoGeneral();
                } else {
                    modalBonito({
                        tipo: 'error',
                        titulo: 'Error',
                        mensaje: res.mensaje
                    });
                }
            },
            error: function (e) {
                cerrarcargando();
                console.error(e);
                modalBonito({
                    tipo: 'error',
                    titulo: 'Error',
                    mensaje: 'Error en la petición al servidor.'
                });
            }
        });
    });

    $('a[href="#consoldadogeneralterminado"]').on('shown.bs.tab', function (e) {
        // Ajuste adicional si es necesario (por ejemplo, por responsive)
        setTimeout(function () {
            $('#lista-consolidado-general-terminado').DataTable().columns.adjust();
        }, 100);
    });

    /* ===============================
       DOBLE CLICK DETALLE CONSOLIDADO GENERAL
       =============================== */
    $(document).on('dblclick', '.fila-detalle-consolidado-general', function () {
        let detalle_string = $(this).data('detalle');
        let nom_producto = $(this).data('nombre');
        let tbodyInferior = $('#tablaDetalleInferiorGeneral tbody');
        let tableId = "#tablaDetalleInferiorGeneral";

        // ✅ 1. DESTRUIR DATATABLE EXISTENTE (si existe)
        if ($.fn.DataTable.isDataTable(tableId)) {
            $(tableId).DataTable().destroy();
        }

        // Limpiar y preparar
        tbodyInferior.empty();
        $('#titulo-producto-detalle-general').text(nom_producto);
        $('#contenedor-detalle-producto-consolidado-general').slideDown();

        // Scroll suave hacia el detalle
        $('html, body').animate({
            scrollTop: $("#contenedor-detalle-producto-consolidado-general").offset().top
        }, 800);

        if (detalle_string) {
            // Separador de pedidos: ' [SEP] '
            let pedidos = detalle_string.split(' [SEP] ');

            if (pedidos.length > 0 && pedidos[0] !== "") {
                pedidos.forEach(p_str => {
                    // Separador de campos: ' [FLD] '
                    // Estructura esperada desde SQL:
                    // FECHA [FLD] ID_PEDIDO [FLD] AREA [FLD] GLOSA [FLD] CANTIDAD
                    let partes = p_str.split(' [FLD] ');

                    if (partes.length >= 2) {
                        let fecha = partes[0] ? partes[0].trim() : '';
                        let id = partes[1] ? partes[1].trim() : '';
                        let area = partes[2] ? partes[2].trim() : '';
                        let glosa = partes[3] ? partes[3].trim() : '-';
                        let cantidad = partes[4] ? partes[4].trim() : "0.00";
                        let centro = partes[5] ? partes[5].trim() : ''; // 🔥 Nuevo: Centro

                        // Limpieza de cantidad
                        let cantFloat = parseFloat(cantidad);
                        if (isNaN(cantFloat)) cantFloat = 0.00;

                        tbodyInferior.append(`
                            <tr>
                                <td class="text-center">${fecha}</td>
                                <td class="text-center font-bold">${id}</td>
                                <td class="text-center font-bold">${area}</td>
                                <td class="text-center font-bold">${centro}</td>
                                <td class="small">${glosa}</td>
                                <td class="text-center font-bold" style="font-size: 1.1em;">
                                    ${cantFloat.toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        })}
                                </td>
                            </tr>
                        `);
                    }
                });

                // ✅ 4. AHORA SÍ, INICIALIZAR DATATABLE (después de tener los datos)
                let newTable = $(tableId).DataTable({
                    responsive: true,
                    autoWidth: true,
                    lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
                    scrollX: true,
                    scrollY: "300px",
                    ordering: false,
                    pageLength: 5000,
                    destroy: false, // No es necesario porque ya destruimos manualmente
                    initComplete: function () {
                        // Ajustar columnas después de inicializar
                        this.api().columns.adjust();
                    }
                });

                // Ajuste adicional si es necesario (por ejemplo, por responsive)
                setTimeout(function () {
                    newTable.columns.adjust();
                }, 100);

            } else {
                tbodyInferior.html('<tr><td colspan="5" class="text-center">No hay detalles disponibles en la cadena.</td></tr>');
            }
        } else {
            tbodyInferior.html('<tr><td colspan="5" class="text-center">No hay detalles disponibles para este producto.</td></tr>');
        }
    });

    // EVENTO PARA APROBAR EL CONSOLIDADO GENERAL
    $(document).on('click', '#btn-aprobar-consolidado-general', function () {

        let _token = $('#token').val();
        let $boton = $(this);

        if (id_consolidado_general_seleccionado === '') {
            modalBonito({
                tipo: 'error',
                titulo: 'Error',
                mensaje: 'No hay un consolidado general seleccionado.'
            });
            return;
        }

        modalBonito({
            tipo: 'success',
            icono: '✅',
            titulo: 'Aprobar Consolidado General',
            mensaje: '¿Está seguro de <b>aprobar</b> este consolidado general?',
            confirmar: true,
            onConfirm: function () {

                // 🔒 Deshabilitamos botón para evitar doble click
                $boton.prop('disabled', true);

                // 🔒 Abrimos loader global (bloquea toda la UI)
                abrircargando();

                $.ajax({
                    type: 'POST',
                    url: carpeta + '/ajax-aprobar-consolidado-general-op',
                    data: {
                        _token: _token,
                        id_consolidado_general: id_consolidado_general_seleccionado
                    },

                    success: function (res) {

                        if (res.success) {

                            modalBonito({
                                tipo: 'success',
                                icono: '✔',
                                titulo: 'Éxito',
                                mensaje: res.mensaje
                            });

                            // 🔒 Mantenemos el loader activo
                            // 🔒 Bloqueamos todos los botones por seguridad
                            $('button').prop('disabled', true);

                            // 🔄 Recargamos la página
                            setTimeout(function () {
                                location.reload();
                            }, 1000);

                        } else {

                            cerrarcargando();
                            $boton.prop('disabled', false);

                            modalBonito({
                                tipo: 'error',
                                icono: '❌',
                                titulo: 'Error',
                                mensaje: res.mensaje
                            });
                        }
                    },

                    error: function (e) {

                        cerrarcargando();
                        $boton.prop('disabled', false);

                        console.error(e);

                        modalBonito({
                            tipo: 'error',
                            titulo: 'Error',
                            mensaje: 'Error en la petición al servidor.'
                        });
                    }
                });
            }
        });
    });

    // EVENTO PARA DESCARGAR EXCEL DEL DETALLE
    $(document).on('click', '#btn-descargar-excel', function (e) {
        e.preventDefault();
        if (typeof id_consolidado_general_seleccionado === 'undefined' || id_consolidado_general_seleccionado === '') {
            modalBonito({
                tipo: 'error',
                titulo: 'Error',
                mensaje: 'No hay un consolidado seleccionado.'
            });
            return;
        }

        let familia_id = $('#familia_id').val(); window.location.href = carpeta + '/descargar-excel-detalle-consolidado-general/' + id_consolidado_general_seleccionado + '/' + familia_id;
    });

    // EVENTO PARA DESCARGAR EXCEL DEL DETALLE
    $(document).on('click', '#btn-descargar-excel-area', function (e) {
        e.preventDefault();
        if (typeof id_consolidado_general_seleccionado === 'undefined' || id_consolidado_general_seleccionado === '') {
            modalBonito({
                tipo: 'error',
                titulo: 'Error',
                mensaje: 'No hay un consolidado seleccionado.'
            });
            return;
        }

        let familia_id = $('#familia_id').val(); window.location.href = carpeta + '/descargar-excel-detalle-consolidado-general-area/' + id_consolidado_general_seleccionado + '/' + familia_id;
    });

    // ============================================
    // REPORTE ESTADO: DOBLE CLICK VER DETALLE
    // ============================================
    $(document).on('dblclick', '.reporteordenpedidoestado .fila-pedido', function (e) {

        let idPedido = $(this).data('id');
        let _token = $('#token').val() || $('meta[name="csrf-token"]').attr('content');

        if (!idPedido) return;

        // Visual
        abrircargando();

        $.ajax({
            type: "POST",
            url: carpeta + "/ver-detalle-pedido-resumen",
            data: {
                _token: _token,
                orden_pedido_id: idPedido
            },
            success: function (resp) {
                cerrarcargando();
                $('.modal-detalle-pedido-container').html(resp);
                $('#modal-detalle-pedido').niftyModal('show');
            },
            error: function (xhr) {
                cerrarcargando();
                modalBonito({
                    tipo: 'error',
                    icono: '❌',
                    titulo: 'Error',
                    mensaje: 'No se pudo cargar el detalle del pedido.'
                });
            }
        });
    });

    // ============================================
    // ELIMINAR CONSOLIDADO GENERAL
    // ============================================
    $(document).on('click', '#btn-elimnar-consolidado-general', function (e) {
        let id_consolidado_general = $(this).data('id');
        let _token = $('#token').val() || $('meta[name="csrf-token"]').attr('content');

        if (!id_consolidado_general) {
            modalBonito({ tipo: 'error', titulo: 'Error', mensaje: 'No se pudo identificar el consolidado.' });
            return;
        }

        modalBonito({
            tipo: 'info',
            icono: '💾',
            titulo: 'Eliminar consolidado',
            mensaje: '¿Está seguro de eliminar el consolidado general?',
            confirmar: true,
            onConfirm: function () {
                abrircargando();
                $.ajax({
                    type: "POST",
                    url: carpeta + "/ajax-eliminar-consolidado-general-op",
                    data: { _token: _token, id_consolidado_general: id_consolidado_general },
                    success: function (resp) {
                        cerrarcargando();
                        if (resp.success) {
                            modalBonito({ tipo: 'success', icono: '✅', titulo: 'Eliminado', mensaje: resp.mensaje });
                            setTimeout(function () {
                                window.location.href = window.location.pathname + window.location.search + "#consoldadogeneralterminado";
                                location.reload();
                            }, 1500);
                        } else {
                            modalBonito({ tipo: 'error', icono: '❌', titulo: 'Error', mensaje: resp.mensaje });
                        }
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        modalBonito({ tipo: 'error', icono: '❌', titulo: 'Error', mensaje: 'Ocurrió un error al intentar eliminar el consolidado.' });
                    }
                });
            }
        });
    });
    $(document).on('click', '#btn-eliminar-consolidado-sede', function (e) {
        let id_consolidado = $(this).data('id');
        let _token = $('#token').val() || $('meta[name="csrf-token"]').attr('content');

        if (!id_consolidado) {
            modalBonito({ tipo: 'error', titulo: 'Error', mensaje: 'No se pudo identificar el consolidado.' });
            return;
        }

        modalBonito({
            tipo: 'info',
            icono: '🗑️',
            titulo: 'Eliminar consolidado',
            mensaje: '¿Está seguro de eliminar el consolidado de sede?',
            confirmar: true,
            onConfirm: function () {
                abrircargando();
                $.ajax({
                    type: "POST",
                    url: carpeta + "/ajax-eliminar-consolidado-op",
                    data: { _token: _token, id_consolidado: id_consolidado },
                    success: function (resp) {
                        cerrarcargando();
                        if (resp.success) {
                            modalBonito({ tipo: 'success', icono: '✅', titulo: 'Eliminado', mensaje: resp.mensaje });
                            setTimeout(function () {
                                window.location.href = window.location.pathname + window.location.search + "#ordenpedidoconsolidadoterminado";
                                location.reload();
                            }, 1500);
                        } else {
                            modalBonito({ tipo: 'error', icono: '❌', titulo: 'Error', mensaje: resp.mensaje });
                        }
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        modalBonito({ tipo: 'error', icono: '❌', titulo: 'Error', mensaje: 'Ocurrió un error al intentar eliminar el consolidado.' });
                    }
                });
            }
        });
    });

    // FILTRAR LISTA DE CONSOLIDADOS POR ESTADO CON DATA TABLES PAGINACIÓN 20
    // ============================================
    if ($('#tabla-consolidados-sede').length > 0 && $.fn.dataTable) {
        var tableConsolidados = $('#tabla-consolidados-sede').DataTable({
            "pageLength": 20,
            "searching": true,
            "ordering": true,
            "order": [[0, "desc"]],
            "dom": "<'row be-datatable-body'<'col-sm-12'tr>>" +
                   "<'row be-datatable-footer'<'col-sm-5'i><'col-sm-7'p>>",
            "language": {
                "sProcessing":     "Procesando...",
                "sLengthMenu":     "Mostrar _MENU_ registros",
                "sZeroRecords":    "No se encontraron resultados",
                "sEmptyTable":     "Ningún dato disponible en esta tabla",
                "sInfo":           "Mostrando del _START_ al _END_ de _TOTAL_ consolidados",
                "sInfoEmpty":      "Mostrando del 0 al 0 de 0 consolidados",
                "sInfoFiltered":   "(filtrado de _MAX_ registros)",
                "sInfoPostFix":    "",
                "sSearch":         "Buscar:",
                "sUrl":            "",
                "sInfoThousands":  ",",
                "sLoadingRecords": "Cargando...",
                "oPaginate": {
                    "sFirst":    "Primero",
                    "sLast":     "Último",
                    "sNext":     "Siguiente",
                    "sPrevious": "Anterior"
                }
            }
        });

        // Extensión de búsqueda personalizada de DataTables para filtrar por estado y centro
        $.fn.dataTable.ext.search.push(
            function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'tabla-consolidados-sede') {
                    return true;
                }
                var rowNode = tableConsolidados.row(dataIndex).node();
                var codEstado = $(rowNode).data('estado');
                var codCentro = $(rowNode).data('centro');

                // 1. Filtro por Centro
                var filtroCentro = $('#filtro-centro-consolidado').val();
                if (filtroCentro && filtroCentro !== 'TODO') {
                    if (codCentro !== filtroCentro) {
                        return false;
                    }
                }

                // 2. Filtro por Estado
                var filtroValue = $('#filtro-estado-consolidado').val();
                if (filtroValue === 'GENERADO') {
                    return codEstado === 'ETM0000000000001';
                } else if (filtroValue === 'CERRADO') {
                    return codEstado === 'ETM0000000000015' || codEstado === 'ETM0000000000005';
                }
                return true;
            }
        );

        function actualizarFiltroConsolidados() {
            tableConsolidados.draw();
            var total = tableConsolidados.rows({ search: 'applied' }).count();
            $('#contador-consolidados').text(total);
        }

        $(document).on('change', '#filtro-estado-consolidado', function () {
            actualizarFiltroConsolidados();
        });

        $(document).on('change', '#filtro-centro-consolidado', function () {
            $('.fila-consolidado-generado').removeClass('background-fila-activa');
            $('#lista-detalle-consolidado-container').html('');
            id_consolidado_seleccionado = '';
            actualizarFiltroConsolidados();
        });

        // Ejecutar actualización inicial del contador
        setTimeout(function () {
            actualizarFiltroConsolidados();
        }, 600);
    }

    /* =================================
       PREVISUALIZACIÓN DE ARCHIVOS
       ================================= */
    $(document).on('change', '#formFile', function () {
        var input = this;
        var container = $('#previsualizacion-archivos-orden');
        container.empty().show();

        if (input.files && input.files.length > 0) {
            $.each(input.files, function (i, file) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    var fileUrl = e.target.result;
                    var ext = file.name.split('.').pop().toLowerCase();
                    var isExcel = ['xls', 'xlsx', 'csv'].includes(ext);
                    var isWord = ['doc', 'docx'].includes(ext);
                    var isPDF = ext === 'pdf';

                    var iconClass = 'fa-file-o';
                    var iconColor = '#95a5a6';
                    if (isPDF) {
                        iconClass = 'fa-file-pdf-o';
                        iconColor = '#e74c3c';
                    } else if (isExcel) {
                        iconClass = 'fa-file-excel-o';
                        iconColor = '#27ae60';
                    } else if (isWord) {
                        iconClass = 'fa-file-word-o';
                        iconColor = '#2980b9';
                    }

                    var previewContent = '';
                    if (isPDF) {
                        previewContent = `
                            <object data="${fileUrl}" type="application/pdf" style="width: 100%; height: 100%;">
                                <div style="padding-top: 40px; color: #999;">
                                    <i class="fa ${iconClass}" style="font-size: 50px; color: ${iconColor};"></i>
                                    <p style="font-size: 11px; margin-top: 10px;">Vista previa no disponible</p>
                                </div>
                            </object>`;
                    } else {
                        previewContent = `
                            <div style="padding-top: 40px; color: #999; height: 100%;">
                                <i class="fa ${iconClass}" style="font-size: 50px; color: ${iconColor};"></i>
                                <p style="font-size: 11px; margin-top: 10px; font-weight: bold;">${ext.toUpperCase()}</p>
                                <p style="font-size: 9px; color: #aaa; margin-top: 5px;">Haga clic en el ojo para descargar</p>
                            </div>`;
                    }

                    var cardHtml = `
                        <div class="col-xs-12 col-sm-6 col-md-4 col-lg-3" style="margin-bottom: 20px;">
                            <div class="panel panel-default shadow-soft" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background: #fff;">
                                <div class="panel-heading" style="background: #1d3a6d; color: #fff; padding: 5px 10px; font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${file.name}">
                                    <i class="fa ${iconClass}"></i> ${file.name}
                                </div>
                                <div class="panel-body" style="padding: 10px; text-align: center;">
                                    <div style="height: 160px; position: relative; background: #f8f9fa; border-radius: 4px; overflow: hidden;">
                                        ${previewContent}
                                    </div>
                                    <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center;">
                                        <span style="font-size: 10px; color: #777; font-weight: bold;">
                                            ${(file.size / 1024 / 1024).toFixed(2)} MB
                                        </span>
                                        <a href="${fileUrl}" download="${file.name}" class="btn btn-xs btn-primary" title="Descargar archivo" style="border-radius: 4px;">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    container.append(cardHtml);
                };
                reader.readAsDataURL(file);
            });
        }
    });

});

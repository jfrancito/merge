@extends('template_lateral')
@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.min.css" crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/file/fileinput.css') }} "/>
    <style>
        /* Estilos premium para desenfocar el fondo cuando un modal está abierto */
        .be-content:has(.modal-show) .main-content {
            filter: blur(8px) brightness(0.85) contrast(0.95);
            transition: filter 0.4s ease-in-out;
            pointer-events: none; /* Evitar interacciones con el fondo */
        }
        .main-content {
            transition: filter 0.4s ease-in-out;
        }
        /* Altura fija scrollable para el listado de opciones de Select2 en modales */
        .select2-container--default .select2-results > .select2-results__options {
            max-height: 200px !important;
            overflow-y: auto !important;
        }
    </style>
@stop

@section('section')
<div class="be-content registrocomprobante hextorno">
    <div class="main-content container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="panel panel-default panel-border-color panel-border-color-success">
                    <div class="panel-heading">{{ $titulo }} 
                            @include('comprobante.hextorno')
                    </div>
                    <div class="panel-body">
                      @include('comprobante.lista.detallecomprobanteadministradornuevo')
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('comprobante.modal.mregistrorequerimiento')
    @include('usuario.modal.musuario')

    <div id="modal-cambiar-forma-pago" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 460px;">
            <div class="modal-content" style="border-radius: 10px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                <div class="modal-header" style="background: linear-gradient(135deg, #1d3a6d 0%, #2a5298 100%); color: #fff; border-bottom: none; padding: 16px 20px;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.85; text-shadow: none;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" style="font-weight: 600; font-size: 16px; margin: 0;">
                        <i class="fa fa-exchange" style="margin-right: 8px;"></i> Cambiar Forma de Pago
                    </h4>
                </div>
                <div class="modal-body" style="padding: 22px 24px; background-color: #f9fbfd;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="select_tipo_pago" style="font-weight: 600; color: #334155; font-size: 13px; margin-bottom: 8px; display: block;">
                            Seleccione la nueva forma de pago:
                        </label>
                        <select id="select_tipo_pago" class="form-control select2" style="width: 100%;">
                            <option value="">Seleccione...</option>
                            @if(isset($combo_tipo_pago))
                                @foreach($combo_tipo_pago as $cod_cat => $nom_cat)
                                    <option value="{{ $cod_cat }}" @if(isset($tp) && $tp->COD_CATEGORIA == $cod_cat) selected @endif>{{ $nom_cat }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="background-color: #fff; border-top: 1px solid #e2e8f0; padding: 12px 20px;">
                    <button type="button" class="btn btn-default" data-dismiss="modal" style="border-radius: 6px; padding: 6px 14px;">
                        Cancelar
                    </button>
                    <button type="button" id="btn-guardar-forma-pago" class="btn btn-primary" style="background-color: #1d3a6d; border-color: #1d3a6d; border-radius: 6px; padding: 6px 16px; font-weight: 600;">
                        <i class="fa fa-save" style="margin-right: 5px;"></i> Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="modal-exito-forma-pago" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.22);">
                <div class="modal-body text-center" style="padding: 32px 28px 24px; background-color: #ffffff;">
                    <div style="width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 50%; background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%); display: flex; align-items: center; justify-content: center;">
                        <i class="fa fa-check" style="font-size: 30px; color: #16a34a;"></i>
                    </div>
                    <h4 style="font-weight: 700; color: #1e293b; font-size: 19px; margin: 0 0 10px;">
                        ¡Forma de pago actualizada!
                    </h4>
                    <p style="color: #475569; font-size: 14px; line-height: 1.5; margin: 0 0 16px;">
                        La forma de pago y las fechas de la orden de compra se actualizaron correctamente.
                    </p>
                    <div style="background-color: #eff6ff; border-left: 4px solid #1d3a6d; border-radius: 6px; padding: 12px 14px; text-align: left;">
                        <p style="color: #1e3a8a; font-size: 13px; margin: 0; font-weight: 500;">
                            <i class="fa fa-info-circle" style="margin-right: 6px;"></i>
                            Debido a esta modificación, es necesario que <b>cargue manualmente el PDF de la Orden de Compra</b> en la sección <b>Subir Archivos</b>.
                        </p>
                    </div>
                </div>
                <div class="modal-footer" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 14px 24px; text-align: center;">
                    <button type="button" id="btn-aceptar-forma-pago" class="btn btn-primary" style="background: linear-gradient(135deg, #1d3a6d 0%, #2a5298 100%); border: none; border-radius: 8px; padding: 9px 28px; font-weight: 600; font-size: 14px; box-shadow: 0 4px 10px rgba(29, 58, 109, 0.25);">
                        Aceptar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>


@stop

@section('script')


  <script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>


  <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

  <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>


    <script src="{{ asset('public/js/file/bootstrap.bundle.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('public/js/file/fileinput.js?v='.$version) }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/file/locales/es.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/general.js') }}" type="text/javascript"></script>

   <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>
 
    <script type="text/javascript">

        $.fn.niftyModal('setDefaults',{
          overlaySelector: '.modal-overlay',
          closeSelector: '.modal-close',
          classAddAfterOpen: 'modal-show',
          beforeClose: function(modal, event) {
              // Si el cierre es gatillado por hacer clic en el overlay de fondo, evitar el cierre
              if (event && ($(event.target).hasClass('modal-overlay') || $(event.target).hasClass('md-overlay'))) {
                  return false;
              }
          }
        });

        $(document).ready(function(){
            //initialize the javascript
            App.init();
            App.formElements();
            $('form').parsley();

            $('.cuentanumero').on('keypress', function (e) {
                // Permitir solo números (0-9)
                var charCode = e.which ? e.which : e.keyCode;
                if (charCode < 48 || charCode > 57) {
                    e.preventDefault(); // Evita que se inserten caracteres no válidos
                }
            });

            // Opcional: evitar pegar texto que no sea numérico
            $('.cuentanumero').on('paste', function (e) {
                var pasteData = e.originalEvent.clipboardData.getData('text');
                if (!/^\d+$/.test(pasteData)) {
                    e.preventDefault(); // Evita que se peguen caracteres no válidos
                }
            });

        });
    </script> 

    <script type="text/javascript">
        @foreach($tarchivos as $index => $item) 

            var extension = '{{$item->TXT_FORMATO}}';
            if(extension=='ZIP'){
                extension = 'XML';
            }


            $('#file-{{$item->COD_CATEGORIA_DOCUMENTO}}').fileinput({
              theme: 'fa5',
              language: 'es',
              allowedFileExtensions: [extension],
            });


        @endforeach
    </script>
  <script src="{{ asset('public/js/comprobante/registro.js?v='.$version) }}" type="text/javascript"></script>
  <script src="{{ asset('public/js/comprobante/hextorno.js?v='.$version) }}" type="text/javascript"></script>
    
@stop


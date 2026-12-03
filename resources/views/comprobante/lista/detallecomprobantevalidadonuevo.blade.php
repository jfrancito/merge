<div class="listadatos">  
        <div class="container">

          <div class="row">
            <div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
              @include('comprobante.form.ordencompra.comparar')
            </div>
            <div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
              @if($fedocumento->OPERACION_DET == 'SIN_XML') @include('comprobante.form.ordencompra.datosfactura') @endif
              @if($fedocumento->OPERACION_DET != 'SIN_XML') @include('comprobante.form.ordencompra.sunat') @endif 
              @include('comprobante.form.ordencompra.infodetraccion')
              @include('comprobante.form.ordencompra.ordeningreso')
            </div>
            <div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
              @include('comprobante.form.ordencompra.seguimiento')
            </div> 
          </div>

          <div class="row">
            <div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
              @include('comprobante.form.ordencompra.archivos')
            </div>

            <div class="col-xs-12 col-sm-6 col-md-8 col-lg-8">
              @include('comprobante.form.ordencompra.informacion')
                  @if(count($lista_anticipo_merge)>0)
                    @include('comprobante.form.ordencompra.anticipomerge')
                  @endif
              
            </div>
          </div>

          
          <div class="row">
            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
              @include('comprobante.form.ordencompra.pagobanco')
            </div>
          </div>

          
          <div class="row">
            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
              @include('comprobante.form.ordencompra.verarchivopdf')
            </div>
          </div>
          
          <div class="row">
            <div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
              <div class="panel panel-default panel-contrast">
                <div class="panel-heading" style="background: #cc0000;color: #fff;">ARCHIVOS OBSERVADOS
                </div>
                <div class="panel-body panel-body-contrast">
                  <table class="table table-condensed table-striped">
                    <thead>
                      <tr>
                        <th>Nro</th>
                        <th>Nombre</th>      
                        <th>Archivo</th>       
                        <th>Opciones</th>
                      </tr>
                    </thead>
                    <tbody>
                        @foreach($archivosanulados as $index => $item)  
                          <tr>
                            <td>{{$index + 1}}</td>
                            <td>{{$item->DESCRIPCION_ARCHIVO}}</td>
                            <td>{{$item->NOMBRE_ARCHIVO}}</td>

                            <td class="rigth">
                              <div class="btn-group btn-hspace">
                                <button type="button" data-toggle="dropdown" class="btn btn-default dropdown-toggle">Acción <span class="icon-dropdown mdi mdi-chevron-down"></span></button>
                                <ul role="menu" class="dropdown-menu pull-right">
                                  <li>
                                    <a href="{{ url('/descargar-archivo-requerimiento-anulado/'.$item->TIPO_ARCHIVO.'/'.$idopcion.'/'.$linea.'/'.substr($ordencompra->COD_ORDEN, 0,6).'/'.Hashids::encode(substr($ordencompra->COD_ORDEN, -10))) }}">
                                      Descargar
                                    </a>  
                                  </li>
                                </ul>
                              </div>
                            </td>
                          </tr>
                        @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

          </div>

          <div class="row">
            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
              <div class="panel panel-default panel-contrast">
                <div class="panel-heading" style="background: #1d3a6d; color: #fff;">
                  HISTORIAL DE DESPACHOS REALIZADOS ({{ count($despachos) }})
                </div>
                <div class="panel-body panel-body-contrast">
                  @if(count($despachos) > 0)
                    @foreach($despachos as $despacho)
                      <div class="panel panel-default" style="margin-bottom: 15px;">
                        <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center;">
                          <strong>Despacho #{{ $despacho->NRO_DESPACHO }}</strong>
                          <span class="text-muted">
                            {{ $despacho->FECHA_DESPACHO ? date('d/m/Y H:i', strtotime($despacho->FECHA_DESPACHO)) : '-' }}
                          </span>
                        </div>
                        <div class="panel-body">
                          @if(!empty($despacho->OBSERVACION))
                            <p style="margin-bottom: 12px;"><strong>Observación:</strong> {{ $despacho->OBSERVACION }}</p>
                          @endif

                          @php
                            $productosDespacho = $despachoDetalles->get($despacho->ID, collect());
                            $archivosDespacho = $despachoArchivos->get($despacho->ID, collect());
                          @endphp

                          @if(count($productosDespacho) > 0)
                            <div class="table-responsive" style="margin-bottom: 12px;">
                              <table class="table table-condensed table-striped table-bordered" style="margin-bottom: 0;">
                                <thead>
                                  <tr>
                                    <th>Producto</th>
                                    <th class="text-right" style="width: 180px;">Cantidad Despachada</th>
                                  </tr>
                                </thead>
                                <tbody>
                                  @foreach($productosDespacho as $prod)
                                    <tr>
                                      <td>{{ $prod->TXT_PRODUCTO }}</td>
                                      <td class="text-right">{{ number_format((float)$prod->CANTIDAD_DESPACHADA, 2) }}</td>
                                    </tr>
                                  @endforeach
                                </tbody>
                              </table>
                            </div>
                          @else
                            <p class="text-muted" style="margin-bottom: 12px;">No hay productos registrados para este despacho.</p>
                          @endif

                          @if(count($archivosDespacho) > 0)
                            <div>
                              @foreach($archivosDespacho as $archivo)
                                <a href="{{ route('descargar-archivo-despacho-oc', ['idDocumento' => $archivo->ID_DOCUMENTO, 'despachoId' => $archivo->DESPACHO_ID, 'tipoArchivo' => $archivo->TIPO_ARCHIVO]) }}"
                                   class="btn btn-sm btn-danger"
                                   style="margin-right: 6px; margin-bottom: 4px;">
                                  <i class="mdi mdi-file-pdf"></i>
                                  {{ $archivo->DESCRIPCION_ARCHIVO ?: $archivo->NOMBRE_ARCHIVO }}
                                </a>
                              @endforeach
                            </div>
                          @endif
                        </div>
                      </div>
                    @endforeach
                  @else
                    <p class="text-muted" style="margin-bottom: 0;">No se han registrado despachos para esta orden de compra.</p>
                  @endif
                </div>
              </div>
            </div>
          </div>

        </div>
</div>



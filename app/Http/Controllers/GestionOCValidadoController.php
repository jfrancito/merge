<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Modelos\Grupoopcion;
use App\Modelos\Opcion;
use App\Modelos\Rol;
use App\Modelos\RolOpcion;
use App\Modelos\VMergeOC;
use App\Modelos\FeFormaPago;
use App\Modelos\FeDetalleDocumento;
use App\Modelos\FeDocumento;
use App\Modelos\Estado;
use App\Modelos\CMPCategoria;
use App\Modelos\FeDocumentoHistorial;
use App\Modelos\Archivo;
use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\CMPOrden;
use App\Modelos\FeRefAsoc;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\CMPDocAsociarCompra;
use App\Modelos\STDEmpresa;
use App\Modelos\STDTrabajador;
use App\Modelos\ContratoAnticipo;
use App\Modelos\ContratoAnticipoDetalle;


use Greenter\Parser\DocumentParserInterface;
use Greenter\Xml\Parser\InvoiceParser;
use Greenter\Xml\Parser\NoteParser;
use Greenter\Xml\Parser\PerceptionParser;

use App\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Session;
use View;
use App\Traits\GeneralesTraits;
use App\Traits\ComprobanteTraits;
use Hashids;
use SplFileInfo;
use Maatwebsite\Excel\Facades\Excel;

class GestionOCValidadoController extends Controller
{
    use GeneralesTraits;
    use ComprobanteTraits;


    public function actionModelosComprobantes($idopcion,Request $request) {

        View::share('titulo','Modelos de Comprobante');
        $funcion                =   $this;
        $archivospdf            =   Archivo::where('ID_DOCUMENTO','=','MODELOS000000001')->where('ACTIVO','=','1')->get();

        //dd($archivos);
        return View::make('comprobante/modelocomprobantevalidado',
                         [
                            'archivospdf'           =>  $archivospdf,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }



    public function actionEliminarItemContrato($tipo,$nombrearchivo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo_contrato($idordencompra,$prefijo);

        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_contrato_comprobante_idoc($idoc);

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                                    ->where('TIPO_ARCHIVO','=',$tipo)
                                    ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->first();
        

        Archivo::where('ID_DOCUMENTO','=',$idoc)
                ->where('ACTIVO','=','1')
                ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                ->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                ->where('TIPO_ARCHIVO','=',$tipo)
                    ->update(
                        [
                            'ACTIVO'=>0,
                            'FECHA_MOD'=>$this->fechaactual,
                            'USUARIO_MOD'=>Session::get('usuario')->id
                        ]
                    );

        $ordencompra_t                          =   CMPOrden::where('COD_ORDEN','=',$ordencompra->COD_ORDEN)->first();
        $documento                              =   new FeDocumentoHistorial;
        $documento->ID_DOCUMENTO                =   $ordencompra->COD_DOCUMENTO_CTBLE;
        $documento->DOCUMENTO_ITEM              =   $fedocumento->DOCUMENTO_ITEM;
        $documento->FECHA                       =   $this->fechaactual;
        $documento->USUARIO_ID                  =   Session::get('usuario')->id;
        $documento->USUARIO_NOMBRE              =   Session::get('usuario')->nombre;
        $documento->TIPO                        =   'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO;
        $documento->MENSAJE                     =   '';
        $documento->save();

        //geolocalizacion
        $device_info       =   $request['device_info'];
        $this->con_datos_de_la_pc($device_info,$fedocumento,'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO);
        //geolocalización


        return Redirect::to('aprobar-comprobante-contabilidad-contrato/'.$idopcion.'/'.$linea.'/'.$prefijo.'/'.$idordencompra)->with('bienhecho', 'Item : '.$archivo->DESCRIPCION_ARCHIVO.' Elimino CON EXITO');;


    }

    public function actionEliminarItemNotaCredito($tipo,$nombrearchivo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);

        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_credito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                                    ->where('TIPO_ARCHIVO','=',$tipo)
                                    ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->first();
        

        Archivo::where('ID_DOCUMENTO','=',$idoc)
                ->where('ACTIVO','=','1')
                ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                ->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                ->where('TIPO_ARCHIVO','=',$tipo)
                    ->update(
                        [
                            'ACTIVO'=>0,
                            'FECHA_MOD'=>$this->fechaactual,
                            'USUARIO_MOD'=>Session::get('usuario')->id
                        ]
                    );

        $ordencompra_t                          =   CMPOrden::where('COD_ORDEN','=',$ordencompra->COD_ORDEN)->first();
        $documento                              =   new FeDocumentoHistorial;
        $documento->ID_DOCUMENTO                =   $ordencompra->COD_DOCUMENTO_CTBLE;
        $documento->DOCUMENTO_ITEM              =   $fedocumento->DOCUMENTO_ITEM;
        $documento->FECHA                       =   $this->fechaactual;
        $documento->USUARIO_ID                  =   Session::get('usuario')->id;
        $documento->USUARIO_NOMBRE              =   Session::get('usuario')->nombre;
        $documento->TIPO                        =   'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO;
        $documento->MENSAJE                     =   '';
        $documento->save();


        //geolocalizacion
        $device_info       =   $request['device_info'];
        $this->con_datos_de_la_pc($device_info,$fedocumento,'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO);
        //geolocalización



        return Redirect::to('aprobar-comprobante-contabilidad-nota-credito/'.$idopcion.'/'.$linea.'/'.$prefijo.'/'.$idordencompra)->with('bienhecho', 'Item : '.$archivo->DESCRIPCION_ARCHIVO.' Elimino CON EXITO');;


    }

    public function actionEliminarItemNotaDebito($tipo,$nombrearchivo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);

        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_debito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                                    ->where('TIPO_ARCHIVO','=',$tipo)
                                    ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->first();
        

        Archivo::where('ID_DOCUMENTO','=',$idoc)
                ->where('ACTIVO','=','1')
                ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                ->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                ->where('TIPO_ARCHIVO','=',$tipo)
                    ->update(
                        [
                            'ACTIVO'=>0,
                            'FECHA_MOD'=>$this->fechaactual,
                            'USUARIO_MOD'=>Session::get('usuario')->id
                        ]
                    );

        $ordencompra_t                          =   CMPOrden::where('COD_ORDEN','=',$ordencompra->COD_ORDEN)->first();
        $documento                              =   new FeDocumentoHistorial;
        $documento->ID_DOCUMENTO                =   $ordencompra->COD_DOCUMENTO_CTBLE;
        $documento->DOCUMENTO_ITEM              =   $fedocumento->DOCUMENTO_ITEM;
        $documento->FECHA                       =   $this->fechaactual;
        $documento->USUARIO_ID                  =   Session::get('usuario')->id;
        $documento->USUARIO_NOMBRE              =   Session::get('usuario')->nombre;
        $documento->TIPO                        =   'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO;
        $documento->MENSAJE                     =   '';
        $documento->save();

        //geolocalizacion
        $device_info       =   $request['device_info'];
        $this->con_datos_de_la_pc($device_info,$fedocumento,'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO);
        //geolocalización


        return Redirect::to('aprobar-comprobante-contabilidad-nota-debito/'.$idopcion.'/'.$linea.'/'.$prefijo.'/'.$idordencompra)->with('bienhecho', 'Item : '.$archivo->DESCRIPCION_ARCHIVO.' Elimino CON EXITO');;


    }

    public function actionEliminarItem($tipo,$nombrearchivo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                                    ->where('TIPO_ARCHIVO','=',$tipo)
                                    ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->first();
        
        Archivo::where('ID_DOCUMENTO','=',$idoc)
                ->where('ACTIVO','=','1')
                ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                ->where('NOMBRE_ARCHIVO','=',$nombrearchivo)
                ->where('TIPO_ARCHIVO','=',$tipo)
                    ->update(
                        [
                            'ACTIVO'=>0,
                            'FECHA_MOD'=>$this->fechaactual,
                            'USUARIO_MOD'=>Session::get('usuario')->id
                        ]
                    );

        $ordencompra_t                          =   CMPOrden::where('COD_ORDEN','=',$ordencompra->COD_ORDEN)->first();
        $documento                              =   new FeDocumentoHistorial;
        $documento->ID_DOCUMENTO                =   $ordencompra->COD_ORDEN;
        $documento->DOCUMENTO_ITEM              =   $fedocumento->DOCUMENTO_ITEM;
        $documento->FECHA                       =   $this->fechaactual;
        $documento->USUARIO_ID                  =   Session::get('usuario')->id;
        $documento->USUARIO_NOMBRE              =   Session::get('usuario')->nombre;
        $documento->TIPO                        =   'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO;
        $documento->MENSAJE                     =   '';
        $documento->save();

        //geolocalizacion
        $device_info       =   $request['device_info'];
        $this->con_datos_de_la_pc($device_info,$fedocumento,'ELIMINO ITEM '.$archivo->DESCRIPCION_ARCHIVO);
        //geolocalización
        return Redirect::back()->with('bienhecho', 'Item : '.$archivo->DESCRIPCION_ARCHIVO.' Elimino CON EXITO');

        //return Redirect::to('aprobar-comprobante-contabilidad/'.$idopcion.'/'.$linea.'/'.$prefijo.'/'.$idordencompra)->with('bienhecho', 'Item : '.$archivo->DESCRIPCION_ARCHIVO.' Elimino CON EXITO');;

    }



    public function actionDetalleComprobanteOCValidadoContratoHistorial($idopcion,$linea, $prefijo, $idordencompra, Request $request) {

        View::share('titulo','Detalle de Comprobante Historial');

        $idoc                   =   $this->funciones->decodificarmaestraprefijo_contrato($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_PDF;
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();
        //dd($documentohistorial);

        $funcion                =   $this;

        $archivos               =   $this->lista_archivos_total_sin_voucher($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf_sin_voucher($idoc,$fedocumento->DOCUMENTO_ITEM);



        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();


        //dd($archivos);
        return View::make('comprobante/registrocomprobantevalidadocontrato',
                         [
                            'ordencompra'           =>  $ordencompra,
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'              =>  $archivosanulados,
                            'linea'                 =>  $linea,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }


    public function actionDetalleComprobanteOCValidadoHitorial($idopcion,$linea, $prefijo, $idordencompra, Request $request) {

        View::share('titulo','Detalle de Comprobante Historial');

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc_actual($idoc);

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();

        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();


        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_PDF;
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();

        $funcion                =   $this;
        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $archivos               =   $this->lista_archivos_total_sin_voucher($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf_sin_voucher($idoc,$fedocumento->DOCUMENTO_ITEM);

        //orden de ingreso
        $referencia             =   CMPReferecenciaAsoc::where('COD_TABLA','=',$ordencompra->COD_ORDEN)
                                    ->where('COD_TABLA_ASOC','like','%OI%')->first();
        $ordeningreso           =   array();
        if(count($referencia)>0){
            $ordeningreso       =   CMPOrden::where('COD_ORDEN','=',$referencia->COD_TABLA_ASOC)->first();   
        }    
        $ordencompra_f          =   CMPOrden::where('COD_ORDEN','=',$idoc)->first();
        //dd($archivos);

        ///////////////////ANTICIPO MERGE
        $ocas =     DB::table('FE_REF_ASOC')
                    ->where('ID_DOCUMENTO', $idoc)
                    ->where('COD_ESTADO', 1)
                    ->pluck('LOTE')
                    ->toArray();
        //ANTICIPO
        $lista_anticipo_merge = DB::table('FE_REF_ASOC')
            ->join('FE_DOCUMENTO', 'FE_REF_ASOC.LOTE', '=', 'FE_DOCUMENTO.ID_DOCUMENTO')
            ->where('FE_REF_ASOC.COD_ESTADO', 1)
            ->whereIn('FE_DOCUMENTO.ID_DOCUMENTO', $ocas)
            ->whereIn('FE_DOCUMENTO.COD_ESTADO', ['ETM0000000000005', 'ETM0000000000008'])
            ->get();
        ///////////////////ANTICIPO MERGE

        return View::make('comprobante/registrocomprobantevalidado',
                         [
                            'ordencompra'           =>  $ordencompra,
                            'lista_anticipo_merge'           =>  $lista_anticipo_merge,
                            'ordencompra_f'           =>  $ordencompra_f,
                            'archivospdf'           =>  $archivospdf,
                            'ordeningreso'           =>  $ordeningreso,
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'      =>  $archivosanulados,

                            'linea'                 =>  $linea,
                            
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }



    public function actionListarOCValidado($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        View::share('titulo','Lista Ordenes de Compra');
        $cod_empresa    =   Session::get('usuario')->usuarioosiris_id;

        $fecha_inicio   =   $this->fecha_menos_diez_dias;
        $fecha_fin      =   $this->fecha_sin_hora;
        $proveedor_id   =   'TODO';
        $combo_proveedor=   $this->gn_combo_proveedor_fe_documento($proveedor_id);

        $estado_id      =   'TODO';
        $combo_estado   =   $this->gn_combo_estado_fe_documento($estado_id);


        //falta usuario contacto
        $operacion_id       =   'ORDEN_COMPRA';
        //$operacion_id       =   'ESTIBA';

        $array_contrato     =   $this->array_rol_contrato();
        if (in_array(Session::get('usuario')->rol_id, $array_contrato)) {
            $operacion_id       =   'CONTRATO';
        }

        $combo_operacion    =   array(  'ORDEN_COMPRA' => 'ORDEN COMPRA',
                                        'CONTRATO' => 'CONTRATO',
                                        'CONTRATO_INTERMEDIO' => 'CONTRATO INTERMEDIO',
                                        'ESTIBA' => 'ESTIBA',
                                        'DOCUMENTO_INTERNO_PRODUCCION' => 'DOCUMENTO INTERNO PRODUCCION',
                                        'DOCUMENTO_INTERNO_SECADO' => 'DOCUMENTO INTERNO SECADO',
                                        'DOCUMENTO_SERVICIO_BALANZA' => 'DOCUMENTO POR SERVICIO DE BALANZA',
                                        'DOCUMENTO_INTERNO_COMPRA' => 'DOCUMENTO INTERNO COMPRA',
                                        'COMISION' => 'COMISION',                                        
                                        'LIQUIDACION_COMPRA_ANTICIPO' => 'LIQUIDACION DE COMPRA ANTICIPO',
                                        'PROVISION_GASTO' => 'PROVISION DE GASTO',
                                        'NOTA_CREDITO' => 'NOTA DE CREDITO',
                                        'NOTA_DEBITO' => 'NOTA DE DEBITO',
                                        'ORDEN_COMPRA_ANTICIPO' => 'ORDEN COMPRA ANTICIPO',
                                        'CONTRATO_ANTICIPO' => 'CONTRATO ANTICIPO',

                                    );

        $filtrofecha_id     =   'RE';
        $combo_filtrofecha  =   array('RE' => 'REGISTRO','REA' => 'APROBACION');

        $sede_id            =   'TODO';
        $combo_sede         =   $this->gn_combo_centro_sede('TODO', 'SEDE');

        $array_canjes               =   $this->con_array_canjes();
        if($operacion_id=='ORDEN_COMPRA'){
            $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id, $sede_id);
        }else{
            if($operacion_id=='CONTRATO'){
                $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_contrato($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
            }else if($operacion_id=='CONTRATO_INTERMEDIO'){
                $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_estiba($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id,$operacion_id);
            }else{
                if (in_array($operacion_id, $array_canjes)) {
                    $categoria_id       =   $this->con_categoria_canje($operacion_id);
                    $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_estiba($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id,$operacion_id);
                }
            }
        }


        $funcion        =   $this;
        return View::make('comprobante/listaocvalidado',
                         [
                            'listadatos'        =>  $listadatos,
                            'funcion'           =>  $funcion,
                            'idopcion'          =>  $idopcion,
                            'fecha_inicio'      =>  $fecha_inicio,
                            'fecha_fin'         =>  $fecha_fin,
                            'proveedor_id'      =>  $proveedor_id,
                            'combo_proveedor'   =>  $combo_proveedor,
                            'estado_id'         =>  $estado_id,
                            'combo_estado'      =>  $combo_estado,
                            'operacion_id'      =>  $operacion_id,
                            'combo_operacion'   =>  $combo_operacion,
                            'filtrofecha_id'    =>  $filtrofecha_id,
                            'combo_filtrofecha' =>  $combo_filtrofecha,
                            'sede_id'           =>  $sede_id,
                            'combo_sede'        =>  $combo_sede,

                         ]);
    }



    public function actionListarAjaxBuscarDocumento(Request $request) {

        $fecha_inicio   =   $request['fecha_inicio'];
        $fecha_fin      =   $request['fecha_fin'];
        $proveedor_id   =   $request['proveedor_id'];  
        $estado_id      =   $request['estado_id'];
        $idopcion       =   $request['idopcion'];
        $operacion_id   =   $request['operacion_id'];
        $filtrofecha_id =   $request['filtrofecha_id'];
        $sede_id        =   isset($request['sede_id']) ? $request['sede_id'] : 'TODO';

        if($operacion_id != 'ORDEN_COMPRA'){
            $sede_id    =   'TODO';
        }

        $cod_empresa    =   Session::get('usuario')->usuarioosiris_id;

        if($operacion_id=='ORDEN_COMPRA'){
            $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id, $sede_id);
        }else{

            if($operacion_id=='ORDEN_COMPRA_ANTICIPO'){
                $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_estiba($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id,$operacion_id);
            }else{
                if($operacion_id=='CONTRATO_ANTICIPO'){
                    $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_estiba($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id,$operacion_id);
                }else{
                if($operacion_id=='CONTRATO'){
                    $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_contrato($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                }else{
                    if($operacion_id=='LIQUIDACION_COMPRA_ANTICIPO'){
                        $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_liquidacion_compra_anticipo($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                    }else{
                        if($operacion_id=='NOTA_CREDITO'){
                            $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_nota_credito($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                        }else{
                            if($operacion_id=='NOTA_DEBITO'){
                                $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_nota_debito($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                            }else{

                                if($operacion_id=='PROVISION_GASTO'){
                                    $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_pg($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                                }else{
                                    $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_estiba($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id,$operacion_id);
                                }
                            }
                        }
                    }
                }    
                }





            }
        }

        $funcion        =   $this;
        $combo_sede     =   $this->gn_combo_centro_sede('TODO', 'SEDE');

        return View::make('comprobante/ajax/mergelistaocvalidado',
                         [
                            'fecha_inicio'          =>  $fecha_inicio,
                            'fecha_fin'             =>  $fecha_fin,
                            'proveedor_id'          =>  $proveedor_id,
                            'estado_id'             =>  $estado_id,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                            'cod_empresa'           =>  $cod_empresa,
                            'listadatos'            =>  $listadatos,
                            'ajax'                  =>  true,
                            'operacion_id'          =>  $operacion_id,
                            'sede_id'               =>  $sede_id,
                            'combo_sede'            =>  $combo_sede,
                            'funcion'               =>  $funcion
                         ]);
    }

    public function actionGestionOCValidadoExcelDetallado($fecha_inicio, $fecha_fin, $proveedor_id, $estado_id, $operacion_id, $filtrofecha_id, $idopcion, $sede_id = 'TODO')
    {
        set_time_limit(0);

        $cod_empresa    =   Session::get('usuario')->usuarioosiris_id;
        $fecha_actual   =   date("Y-m-d");
        $titulo         =   'OC-Validado-Detallado-'.$operacion_id;
        $funcion        =   $this;

        if($operacion_id == 'ORDEN_COMPRA'){
            $listadatos = $this->con_lista_cabecera_comprobante_total_gestion($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id, $sede_id);
        } else {
            if($operacion_id == 'ORDEN_COMPRA_ANTICIPO' || $operacion_id == 'CONTRATO_ANTICIPO'){
                $listadatos = $this->con_lista_cabecera_comprobante_total_gestion_estiba($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id,$operacion_id);
            } else {
                if($operacion_id == 'CONTRATO'){
                    $listadatos = $this->con_lista_cabecera_comprobante_total_gestion_contrato($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                } else {
                    if($operacion_id == 'LIQUIDACION_COMPRA_ANTICIPO'){
                        $listadatos = $this->con_lista_cabecera_comprobante_total_gestion_liquidacion_compra_anticipo($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                    } else {
                        if($operacion_id == 'NOTA_CREDITO'){
                            $listadatos = $this->con_lista_cabecera_comprobante_total_gestion_nota_credito($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                        } else {
                            if($operacion_id == 'NOTA_DEBITO'){
                                $listadatos = $this->con_lista_cabecera_comprobante_total_gestion_nota_debito($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                            } else {
                                if($operacion_id == 'PROVISION_GASTO'){
                                    $listadatos = $this->con_lista_cabecera_comprobante_total_gestion_pg($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id);
                                } else {
                                    $listadatos = $this->con_lista_cabecera_comprobante_total_gestion_estiba($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id,$filtrofecha_id,$operacion_id);
                                }
                            }
                        }
                    }
                }
            }
        }

        Excel::create($titulo.'-('.$fecha_actual.')', function($excel) use ($listadatos, $titulo, $funcion, $operacion_id) {
            $excel->sheet('OC DETALLADO', function($sheet) use ($listadatos, $titulo, $funcion, $operacion_id) {
                $sheet->loadView('reporte/excel/listagestionocvalidadoexceldetallado')
                      ->with('listadatos', $listadatos)
                      ->with('titulo', $titulo)
                      ->with('operacion_id', $operacion_id)
                      ->with('funcion', $funcion);
            });
        })->export('xls');
    }






    public function actionListarOCHistorial($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        View::share('titulo','Historial Comprobante');
        $cod_empresa    =   Session::get('usuario')->name;

        //falta usuario contacto
        $operacion_id       =   'ORDEN_COMPRA';
        $combo_operacion    =   array('ORDEN_COMPRA' => 'ORDEN COMPRA','CONTRATO' => 'CONTRATO TRANSPORTE CARGA');

        if($operacion_id=='ORDEN_COMPRA'){
            $listadatos     =   $this->con_lista_cabecera_comprobante_total_gestion_historial($cod_empresa);
        }else{
            $listadatos     =   $this->con_lista_cabecera_comprobante_total_gestion_historial_contrato($cod_empresa,$fecha_inicio,$fecha_fin,$proveedor_id,$estado_id);
        }

        $funcion        =   $this;

        //dd($listadatos);

        return View::make('comprobante/listaocvalidadohistorial',
                         [
                            'listadatos'        =>  $listadatos,
                            'funcion'           =>  $funcion,
                            'idopcion'          =>  $idopcion,
                            'operacion_id'           =>  $operacion_id,
                            'combo_operacion'          =>  $combo_operacion,


                         ]);
    }



    public function actionListarAjaxBuscarDocumentoHistorial(Request $request) {


        $idopcion       =   $request['idopcion'];
        $operacion_id   =   $request['operacion_id'];
        $cod_empresa    =   Session::get('usuario')->name;

        if($operacion_id=='ORDEN_COMPRA'){
            $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_historial($cod_empresa);
        }else{


            $listadatos         =   $this->con_lista_cabecera_comprobante_total_gestion_historial_contrato($cod_empresa);
        }

        $funcion        =   $this;

        return View::make('comprobante/ajax/mergelistaocvalidadohistorial',
                         [

                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                            'cod_empresa'           =>  $cod_empresa,
                            'listadatos'            =>  $listadatos,
                            'ajax'                  =>  true,
                            'operacion_id'            =>  $operacion_id,
                            'funcion'               =>  $funcion
                         ]);
    }


    public function actionDetalleComprobanteOCValidadoContrato($idopcion,$linea, $prefijo, $idordencompra, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $this->funciones->decodificarmaestraprefijo_contrato($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_PDF;
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();
        //dd($documentohistorial);

        $funcion                =   $this;

        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);



        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //transferencia   
        // Verificar si la cadena contiene 'TPS' o 'TPL'

        $resultado = '';
        if (strpos($ordencompra->NRO_ITT, 'TPS') !== false || strpos($ordencompra->NRO_ITT, 'TPL') !== false) {
            $partes = explode(' / ', $ordencompra->NRO_ITT);
            $resultado = $partes[0];
        }
        $transferencia          =   CMPOrden::where('COD_ORDEN','=',$resultado)->first();    

        $transferencia_doc      =   DB::table('CMP.REFERENCIA_ASOC')
                                    ->where('COD_TABLA', $resultado)
                                    ->where(function ($query) {
                                        $query->where('COD_TABLA_ASOC', 'like', '%TPS%')
                                              ->orWhere('COD_TABLA_ASOC', 'like', '%TPL%');
                                    })
                                    ->where('COD_ESTADO', 1)
                                    ->first();

        ///////////////////ANTICIPO MERGE
        $ocas =     DB::table('FE_REF_ASOC')
                    ->where('ID_DOCUMENTO', $idoc)
                    ->where('COD_ESTADO', 1)
                    ->pluck('LOTE')
                    ->toArray();
        //ANTICIPO
        $lista_anticipo_merge = DB::table('FE_REF_ASOC')
            ->join('FE_DOCUMENTO', 'FE_REF_ASOC.LOTE', '=', 'FE_DOCUMENTO.ID_DOCUMENTO')
            ->where('FE_REF_ASOC.COD_ESTADO', 1)
            ->whereIn('FE_DOCUMENTO.ID_DOCUMENTO', $ocas)
            ->whereIn('FE_DOCUMENTO.COD_ESTADO', ['ETM0000000000005', 'ETM0000000000008'])
            ->get();
        ///////////////////ANTICIPO MERGE

        //dd($archivos);
        return View::make('comprobante/registrocomprobantevalidadocontrato',
                         [
                            'ordencompra'           =>  $ordencompra,
                            'lista_anticipo_merge'           =>  $lista_anticipo_merge,
                            
                            'transferencia'         =>  $transferencia,
                            'transferencia_doc'     =>  $transferencia_doc,
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'              =>  $archivosanulados,
                            'linea'                 =>  $linea,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }

    public function actionDetalleComprobanteOCValidadoLiquidacionCompraAnticipo($idopcion,$linea, $prefijo, $idordenpago, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idop                   =   $this->funciones->decodificarmaestraprefijo($idordenpago,$prefijo);        
        $ordenpago              =   $this->con_lista_comprobante_orden_pago_idoc_actual($idop);

        $idoc                   =   $ordenpago->COD_DOCUMENTO_CTBLE;
        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idop)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idop)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa($ordenpago->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordenpago->NRO_DOC.'\\'.$fedocumento->ARCHIVO_XML;
        
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$idop)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();

        $id_autorizacion = $ordenpago->COD_AUTORIZACION;
        $contrato_pago = DB::table('CONTRATO_PAGO')
            ->where('ID_AUTORIZACION', '=', $id_autorizacion)
            ->where('ACTIVO', '=', 1)
            ->first();

        $fecha_entrega_c = '';
        $peso_entrega_c = 0;
        $contrato_anticipo = null;
        $detalles_contrato = collect();
        $pagos_contrato = [];

        if ($contrato_pago) {
            if ($contrato_pago->IND_CONTRATO == 'C') {
                $contrato_anticipo = ContratoAnticipo::where('ID_DOCUMENTO', '=', trim($contrato_pago->ID_DOCUMENTO))->first();
                if ($contrato_anticipo) {
                    $detalles_contrato = ContratoAnticipoDetalle::where('ID_DOCUMENTO', '=', trim($contrato_anticipo->ID_DOCUMENTO))
                                            ->where('ACTIVO', '=', 1)
                                            ->get();

                    $doc_id = trim($contrato_anticipo->ID_DOCUMENTO);
                    $pagos_contrato = DB::select("SELECT * FROM CONTRATO_PAGO WHERE ID_DOCUMENTO = ? OR ID_DOCUMENTO LIKE ?", [$doc_id, "%" . $doc_id . "%"]);
                }
            } else {
                if ($contrato_pago->IND_CONTRATO == 'F') {
                    $fecha_entrega_c = $contrato_pago->FECHA_ENTREGA;
                    $peso_entrega_c = isset($contrato_pago->PESO_ENTREGA) ? $contrato_pago->PESO_ENTREGA : 0;
                }
            }
        }
        //dd($peso_entrega_c);

        $funcion                =   $this;

        $archivos               =   $this->lista_archivos_total($idop,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idop,$fedocumento->DOCUMENTO_ITEM);



        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idop)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        //dd($archivos);
        return View::make('comprobante/registrocomprobantevalidadoliquidacioncompraanticipo',
                         [
                            'ordencompra'           =>  $ordencompra,                            
                            'ordenpago'             =>  $ordenpago,                            
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'      =>  $archivosanulados,
                            'linea'                 =>  $linea,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                            'contrato_anticipo'     =>  $contrato_anticipo,
                            'detalles_contrato'     =>  $detalles_contrato,
                            'pagos_contrato'        =>  $pagos_contrato,
                            'fecha_entrega_c'       =>  $fecha_entrega_c,
                            'peso_entrega_c'        =>  $peso_entrega_c,
                         ]);
    }

    public function actionDetalleComprobanteOCValidadoNotaCredito($idopcion,$linea, $prefijo, $idordencompra, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_credito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_PDF;
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();
        //dd($documentohistorial);

        $funcion                =   $this;

        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);



        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //transferencia   
        // Verificar si la cadena contiene 'TPS' o 'TPL'

        $resultado = '';
        



        //dd($archivos);
        return View::make('comprobante/registrocomprobantevalidadonotacredito',
                         [
                            'ordencompra'           =>  $ordencompra,                            
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'              =>  $archivosanulados,
                            'linea'                 =>  $linea,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }

    public function actionDetalleComprobanteOCValidadoNotaDebito($idopcion,$linea, $prefijo, $idordencompra, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_debito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_PDF;
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();
        //dd($documentohistorial);

        $funcion                =   $this;

        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);



        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //transferencia   
        // Verificar si la cadena contiene 'TPS' o 'TPL'

        $resultado = '';
        



        //dd($archivos);
        return View::make('comprobante/registrocomprobantevalidadonotadebito',
                         [
                            'ordencompra'           =>  $ordencompra,                            
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'              =>  $archivosanulados,
                            'linea'                 =>  $linea,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }

    public function actionDetalleComprobanteOCValidadoPg($idopcion,$linea, $prefijo, $idordencompra, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $this->funciones->decodificarmaestraprefijo_contrato($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_pg_idoc($idoc);
        $ordencompra            =   CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE','=',$idoc)->first();

        $detalleordencompra     =   $this->con_lista_detalle_pg_comprobante_idoc($idoc);

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_PDF;
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();
        //dd($documentohistorial);

        $funcion                =   $this;

        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);



        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //transferencia   
        // Verificar si la cadena contiene 'TPS' o 'TPL'

        $resultado = '';
        



        //dd($archivos);
        return View::make('comprobante/registrocomprobantevalidadopg',
                         [
                            'ordencompra'           =>  $ordencompra,                            
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'              =>  $archivosanulados,
                            'linea'                 =>  $linea,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }


    public function actionDetalleComprobanteOCValidadoContratoIntermedio($idopcion, $lote, Request $request) {

        View::share('titulo', 'Detalle de Comprobante');

        $idoc                   =   $lote;

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $lote . '\\' . $fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $lote . '\\' . $fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $lote . '\\' . $fedocumento->ARCHIVO_PDF;
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $lote)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA', 'DESC')
                                    ->get();


        $funcion                =   $this;
        $archivos               =   $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);


        $archivosanulados       =   Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

        $idoc                   =   rtrim($idoc, "X");
        $fereftop1              =   FeRefAsoc::where('lote', '=', $idoc)->first();

        $lotes = FeRefAsoc::where('lote', '=', $idoc)
            ->select(DB::raw("REPLACE(ID_DOCUMENTO, 'X', '') as ID_DOCUMENTO"))
            ->pluck('ID_DOCUMENTO')
            ->toArray();

        $documento_asociados    =   CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
        $documento_top          =   CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();
        $ordencompra            =   $documento_top;
        $empresa_contrato       =   STDEmpresa::where('COD_EMPR', '=', ($documento_top ? $documento_top->COD_EMPR_EMISOR : ''))->first();
        if (empty($empresa_contrato)) {
            $empresa_contrato   =   STDEmpresa::where('NOM_EMPR', 'like', '%FULL LOGISTICS%')->first();
        }

        return View::make('comprobante/registrocomprobantevalidadoestibaconinter',
                         [
                            'fedocumento'           =>  $fedocumento,
                            'fereftop1'             =>  $fereftop1,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documento_asociados'   =>  $documento_asociados,
                            'documento_top'         =>  $documento_top,
                            'ordencompra'           =>  $ordencompra,
                            'empresa_contrato'      =>  $empresa_contrato,
                            'lote'                  =>  $lote,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'      =>  $archivosanulados,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }

    public function actionDetalleComprobanteOCValidadoEstiba($idopcion,$lote, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $lote;

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$lote.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$lote.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$lote.'\\'.$fedocumento->ARCHIVO_PDF;
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$lote)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();
        $funcion                =   $this;
        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $idoc                   =   rtrim($idoc, "X");
        $fereftop1              =   FeRefAsoc::where('lote','=',$idoc)->first();
        // $lotes                  =   FeRefAsoc::where('lote','=',$idoc)                                        
        //                             ->pluck('ID_DOCUMENTO')
        //                             ->toArray();
        $lotes = FeRefAsoc::where('lote', '=', $idoc)
            ->select(DB::raw("REPLACE(ID_DOCUMENTO, 'X', '') as ID_DOCUMENTO"))
            ->pluck('ID_DOCUMENTO')
            ->toArray();


        $documento_asociados    =   CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE',$lotes)->get();
        $documento_top          =   CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE',$lotes)->first();
        //dd($documento_top);
        return View::make('comprobante/registrocomprobantevalidadoestiba',
                         [
                            'fedocumento'           =>  $fedocumento,
                            'fereftop1'             =>  $fereftop1,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documento_asociados'   =>  $documento_asociados,
                            'documento_top'         =>  $documento_top,
                            'lote'                  =>  $lote,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'      =>  $archivosanulados,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }

    public function actionDetalleComprobanteOCValidadoEstibaOCA($idopcion,$lote, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $lote;

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $lotes                  =   FeRefAsoc::where('lote','=',$idoc)                                        
                                    ->first();
        $idcompra               =   $lotes->ID_DOCUMENTO;
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc_actual($idcompra);
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $ordencompra            =   CMPOrden::where('COD_ORDEN','=',$idcompra)->first();
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $tarchivos              =   CMPDocAsociarCompra::where('COD_ORDEN','=',$ordencompra->COD_ORDEN)->where('COD_ESTADO','=',1)
                                    ->where('TXT_ASIGNADO','=','CONTACTO')
                                    ->get();

        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();

        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);
        //DD($archivospdf);

        //orden de ingreso
        $orden_f                =   CMPOrden::where('COD_ORDEN','=',$idcompra)->first();   
        $conexionbd         = 'sqlsrv';
        if($orden_f->COD_CENTRO == 'CEN0000000000004'){ //rioja
            $conexionbd         = 'sqlsrv_r';
        }else{
            if($orden_f->COD_CENTRO == 'CEN0000000000006'){ //bellavista
                $conexionbd         = 'sqlsrv_b';
            }
        }
        $referencia             =   DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA','=',$ordencompra->COD_ORDEN)
                                    ->orderBy('COD_TABLA_ASOC','desc')
                                    ->where('COD_TABLA_ASOC','like','%OI%')->first();
                                    
        $ordeningreso           =   array();
        if(count($referencia)>0){
            $ordeningreso       =   DB::connection($conexionbd)->table('CMP.ORDEN')->where('COD_ORDEN','=',$referencia->COD_TABLA_ASOC)->first();   
        }                 




        //ORDEN DE SALIDA

        $empresa_relacionada    =   STDEmpresa::where('NRO_DOCUMENTO','=',$fedocumento->RUC_PROVEEDOR)
                                    ->where('IND_RELACIONADO','=',1)
                                    ->first();
        $ordensalida            =   array();


        if(count($empresa_relacionada)>0){

            $documento_venta    =   DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                                    ->where('NRO_SERIE','=',$fedocumento->SERIE)
                                    ->where('NRO_DOC','=',$fedocumento->NUMERO)
                                    ->where('COD_EMPR_EMISOR','=',$empresa_relacionada->COD_EMPR)
                                    ->first();

            if ($documento_venta) {


                $referencia_venta       =   DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA','=',$documento_venta->COD_DOCUMENTO_CTBLE)
                                            ->where(function($query) {
                                                $query->where('COD_TABLA_ASOC', 'like', '%VR%')
                                                      ->orWhere('COD_TABLA_ASOC', 'like', '%VL%');
                                            })->first();

                if(count($referencia_venta)>0){
                    $referencia_os        =   DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA','=',$referencia_venta->COD_TABLA_ASOC)
                                                ->where('COD_TABLA_ASOC','like','%OS%')->first();



                    if(count($referencia_os)>0){
                        $ordensalida       =   DB::connection($conexionbd)->table('CMP.ORDEN')->where('COD_ORDEN','=',$referencia_os->COD_TABLA_ASOC)->first(); 
                    }
                }
            }
        }                 


        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $ordencompra_t          =   CMPOrden::where('COD_ORDEN','=',$idcompra)->first();
        $codigo_sunat           =   'I';
        if($ordencompra_t->IND_VARIAS_ENTREGAS==0){
            $codigo_sunat           =   'N';
        }
        $trabajador             =   STDTrabajador::where('NRO_DOCUMENTO','=',$fedocumento->dni_usuariocontacto)->first();

        $documentoscompra       =   CMPCategoria::where('TXT_GRUPO','=','DOCUMENTOS_COMPRA')
                                    ->where('COD_ESTADO','=',1)
                                    ->where('CODIGO_SUNAT','=',$codigo_sunat)
                                    ->whereNotIn('COD_CATEGORIA',['DCC0000000000003','DCC0000000000004'])
                                    ->get();
        $totalarchivos          =   CMPDocAsociarCompra::where('COD_ORDEN','=',$ordencompra->COD_ORDEN)->where('COD_ESTADO','=',1)
                                    ->pluck('COD_CATEGORIA_DOCUMENTO')
                                    ->toArray();

        $ordencompra_f          =   CMPOrden::where('COD_ORDEN','=',$idcompra)->first();


        //Archivo multiple


        // Construir el array de URLs
        $initialPreview = [];
        foreach ($archivospdf as $archivo) {
            $initialPreview[] = route('serve-fileordencompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO]);
        }
        $initialPreviewConfig = [];
        foreach ($archivospdf as $key => $archivo) {
            $initialPreviewConfig[] = [
                'type'          => "pdf",
                'caption' => $archivo->NOMBRE_ARCHIVO,
                'downloadUrl' => route('serve-fileordencompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO])
            ];
        }

        $ordencompra          =   CMPOrden::where('COD_ORDEN',$idcompra)->first();  
        $empresa_sel          =   STDEmpresa::where('COD_EMPR','=',$ordencompra->COD_EMPR_CLIENTE)->first();
        $fereftop1            =   FeRefAsoc::where('lote','=',$idoc)->first();

        $funcion              =   $this;

        return View::make('comprobante/registrocomprobantevalidadoestibaoca',
                         [
                                'fedocumento'           =>  $fedocumento,
                                'lote'                  =>  $idoc,
                                'empresa_sel'           =>  $empresa_sel,
                                'fereftop1'             =>  $fereftop1,
                                'ordencompra'           =>  $ordencompra,
                                'empresa_relacionada'   =>  $empresa_relacionada,
                                'ordensalida'           =>  $ordensalida,
                                'funcion'               =>  $funcion,

                                'initialPreview'        => json_encode($initialPreview),
                                'initialPreviewConfig'  => json_encode($initialPreviewConfig),

                                'ordeningreso'          =>  $ordeningreso,
                                'linea'                 =>  $fedocumento->DOCUMENTO_ITEM,
                                'archivos'              =>  $archivos,
                                'ordencompra_f'         =>  $ordencompra_f,

                                'trabajador'            =>  $trabajador,
                                'documentoscompra'      =>  $documentoscompra,
                                'totalarchivos'         =>  $totalarchivos,
                                'ordencompra_t'         =>  $ordencompra_t,


                                'documentohistorial'    =>  $documentohistorial,
                                'archivospdf'           =>  $archivospdf,
                                'detalleordencompra'    =>  $detalleordencompra,
                                'detallefedocumento'    =>  $detallefedocumento,
                                'tarchivos'             =>  $tarchivos,

                                'archivosanulados'      =>  $archivosanulados,

                                'tp'                    =>  $tp,
                                'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                                'idoc'                  =>  $idoc,
                         ]);
    }
    public function actionDetalleComprobanteOCValidadoComision($idopcion,$lote, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $lote;

        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();

        $prefijocarperta        =   $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$lote.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$lote.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$lote.'\\'.$fedocumento->ARCHIVO_PDF;
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$lote)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();
        $funcion                =   $this;
        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $lotes                  =   FeRefAsoc::where('lote','=',$idoc)                                        
                                    ->pluck('ID_DOCUMENTO')
                                    ->toArray();
        $documento_asociados    =   $this->gn_lista_comision_asociados_atendidos($lotes,$idoc);
        $documento_top          =   $this->gn_lista_comision_asociados_top($lotes);


        return View::make('comprobante/registrocomprobantevalidadocomision',
                         [
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documento_asociados'   =>  $documento_asociados,
                            'documento_top'         =>  $documento_top,
                            'lote'                  =>  $lote,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'      =>  $archivosanulados,
                            'archivospdf'           =>  $archivospdf,                         
                            'xmlarchivo'            =>  $xmlarchivo,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }


    public function actionDetalleComprobanteOCValidado($idopcion,$linea, $prefijo, $idordencompra, Request $request) {

        View::share('titulo','Detalle de Comprobante');

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $xmlarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_XML;
        $cdrarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_CDR;
        $pdfarchivo             =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.$fedocumento->ARCHIVO_PDF;
        $tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
        $documentohistorial     =   FeDocumentoHistorial::where('ID_DOCUMENTO','=',$ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)
                                    ->orderBy('FECHA','DESC')
                                    ->get();



            //dd($fedocumento->estadoCp);
        if($fedocumento->estadoCp === null || $fedocumento->estadoCp == 0) {

            $token = '';
            if($prefijocarperta =='II'){
                $token           =      $this->generartoken_ii();
            }else{
                $token           =      $this->generartoken_is();
            }

            $fechaemision        =      date_format(date_create($fedocumento->FEC_VENTA), 'd/m/Y');
            $rvalidar            =      $this->validar_xml( $token,
                                            $fedocumento->ID_CLIENTE,
                                            $fedocumento->RUC_PROVEEDOR,
                                            $fedocumento->ID_TIPO_DOC,
                                            $fedocumento->SERIE,
                                            $fedocumento->NUMERO,
                                            $fechaemision,
                                            $fedocumento->TOTAL_VENTA_ORIG);

            $arvalidar = json_decode($rvalidar, true);

            if($arvalidar['success'] == 1){

                FeDocumento::where('ID_DOCUMENTO','=',$ordencompra->COD_ORDEN)
                            ->update(
                                    [
                                        'success'=>$arvalidar['success'],
                                        'message'=>$arvalidar['message'],
                                        'estadoCp'=>'1',
                                        'nestadoCp'=>'ACEPTADO',
                                        'estadoRuc'=>'00',
                                        'nestadoRuc'=>'ACTIVO',
                                        'condDomiRuc'=>'00',
                                        'ncondDomiRuc'=>'HABIDO',
                                    ]);

            }
        }

        //dd($documentohistorial);

        $funcion                =   $this;
        $archivosanulados       =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();


        $archivos               =   $this->lista_archivos_total($idoc,$fedocumento->DOCUMENTO_ITEM);
        $archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);


        //orden de ingreso
        $referencia             =   CMPReferecenciaAsoc::where('COD_TABLA','=',$ordencompra->COD_ORDEN)
                                    ->where('COD_TABLA_ASOC','like','%OI%')->first();
        $ordeningreso           =   array();
        if(count($referencia)>0){
            $ordeningreso       =   CMPOrden::where('COD_ORDEN','=',$referencia->COD_TABLA_ASOC)->first();   
        }    
        $ordencompra_f          =   CMPOrden::where('COD_ORDEN','=',$idoc)->first();

        ///////////////////ANTICIPO MERGE
        $ocas =     DB::table('FE_REF_ASOC')
                    ->where('ID_DOCUMENTO', $idoc)
                    ->where('COD_ESTADO', 1)
                    ->pluck('LOTE')
                    ->toArray();
        //ANTICIPO
        $lista_anticipo_merge = DB::table('FE_REF_ASOC')
            ->join('FE_DOCUMENTO', 'FE_REF_ASOC.LOTE', '=', 'FE_DOCUMENTO.ID_DOCUMENTO')
            ->where('FE_REF_ASOC.COD_ESTADO', 1)
            ->whereIn('FE_DOCUMENTO.ID_DOCUMENTO', $ocas)
            ->whereIn('FE_DOCUMENTO.COD_ESTADO', ['ETM0000000000005', 'ETM0000000000008'])
            ->get();
        ///////////////////ANTICIPO MERGE
        //dd($archivospdf);
        //dd($archivos);

        $despachos = DB::table('FE_DESPACHO_OC')
            ->select('ID', 'NRO_DESPACHO', 'FECHA_DESPACHO', 'OBSERVACION')
            ->where('ID_DOCUMENTO', $idoc)
            ->where('ACTIVO', 1)
            ->orderBy('NRO_DESPACHO', 'DESC')
            ->get();

        $despachoDetalles = DB::table('FE_DESPACHO_OC_DETALLE')
            ->select('DESPACHO_ID', 'TXT_PRODUCTO', 'CANTIDAD_DESPACHADA')
            ->where('ID_DOCUMENTO', $idoc)
            ->where('ACTIVO', 1)
            ->get()
            ->groupBy('DESPACHO_ID');

        $despachoArchivos = DB::table('ARCHIVOS')
            ->select('ID_DOCUMENTO', 'DESPACHO_ID', 'TIPO_ARCHIVO', 'DESCRIPCION_ARCHIVO', 'NOMBRE_ARCHIVO', 'URL_ARCHIVO')
            ->where('ID_DOCUMENTO', $idoc)
            ->whereNotNull('DESPACHO_ID')
            ->where('ACTIVO', 1)
            ->get()
            ->groupBy('DESPACHO_ID');

        return View::make('comprobante/registrocomprobantevalidado',
                         [
                            'ordencompra'           =>  $ordencompra,
                            'lista_anticipo_merge'           =>  $lista_anticipo_merge,
                            'despachos'             =>  $despachos,
                            'despachoDetalles'      =>  $despachoDetalles,
                            'despachoArchivos'      =>  $despachoArchivos,

                            'archivospdf'           =>  $archivospdf,
                            'ordeningreso'          =>  $ordeningreso,
                            'detalleordencompra'    =>  $detalleordencompra,
                            'fedocumento'           =>  $fedocumento,
                            'detallefedocumento'    =>  $detallefedocumento,
                            'documentohistorial'    =>  $documentohistorial,
                            'archivos'              =>  $archivos,
                            'archivosanulados'      =>  $archivosanulados,
                            'ordencompra_f'         =>  $ordencompra_f,
                            'linea'                 =>  $linea,
                            
                            'xmlarchivo'            =>  $xmlarchivo,
                            'tp'                    =>  $tp,
                            'funcion'               =>  $funcion,
                            'idopcion'              =>  $idopcion,
                            'idoc'                  =>  isset($idoc) ? $idoc : (isset($idop) ? $idop : (isset($ordencompra) ? $ordencompra->COD_ORDEN : null)),
                         ]);
    }


    public function actionDescargarLG($tipo,$idopcion,$linea, $idordencompra, Request $request)
    {

        $prefijocarperta        =   $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);
        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idordencompra)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$idordencompra.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){


            $remoteFile = str_replace('\\', '/', $file);

            // Obtener el nombre del archivo desde la ruta
            $fileName = basename($remoteFile);

            // Intentar abrir el archivo remoto
            if ($remoteHandle = fopen($remoteFile, 'rb')) {
                // Enviar los encabezados necesarios para la descarga del archivo
                header('Content-Description: File Transfer');
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($remoteFile));
                
                // Limpiar el búfer de salida
                ob_clean();
                flush();

                // Leer el archivo remoto y enviarlo al navegador
                while (!feof($remoteHandle)) {
                    echo fread($remoteHandle, 8192);
                }

                // Cerrar el manejador de archivo
                fclose($remoteHandle);
                exit;
            } else {
                echo 'No se pudo acceder al archivo remoto.';
            }



            // dd($file);
            // header("Cache-Control: public");
            // header("Content-Description: File Transfer");
            // header("Content-Disposition: attachment; filename=$nombrefile");
            // header("Content-Type: application/xml");
            // header("Content-Transfer-Encoding: binary");


            // readfile($file);


            exit;
        }else{
            dd('Documento no encontrado');
        }

    }


    public function actionDescargar($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        

        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);


        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){


            $remoteFile = str_replace('\\', '/', $file);

            // Obtener el nombre del archivo desde la ruta
            $fileName = basename($remoteFile);

            // Intentar abrir el archivo remoto
            if ($remoteHandle = fopen($remoteFile, 'rb')) {
                // Enviar los encabezados necesarios para la descarga del archivo
                header('Content-Description: File Transfer');
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($remoteFile));
                
                // Limpiar el búfer de salida
                ob_clean();
                flush();

                // Leer el archivo remoto y enviarlo al navegador
                while (!feof($remoteHandle)) {
                    echo fread($remoteHandle, 8192);
                }

                // Cerrar el manejador de archivo
                fclose($remoteHandle);
                exit;
            } else {
                echo 'No se pudo acceder al archivo remoto.';
            }



            // dd($file);
            // header("Cache-Control: public");
            // header("Content-Description: File Transfer");
            // header("Content-Disposition: attachment; filename=$nombrefile");
            // header("Content-Type: application/xml");
            // header("Content-Transfer-Encoding: binary");


            // readfile($file);


            exit;
        }else{
            dd('Documento no encontrado');
        }

    }


    public function actionDescargarAnulado($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','0')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        

        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);


        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){


            $remoteFile = str_replace('\\', '/', $file);

            // Obtener el nombre del archivo desde la ruta
            $fileName = basename($remoteFile);

            // Intentar abrir el archivo remoto
            if ($remoteHandle = fopen($remoteFile, 'rb')) {
                // Enviar los encabezados necesarios para la descarga del archivo
                header('Content-Description: File Transfer');
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($remoteFile));
                
                // Limpiar el búfer de salida
                ob_clean();
                flush();

                // Leer el archivo remoto y enviarlo al navegador
                while (!feof($remoteHandle)) {
                    echo fread($remoteHandle, 8192);
                }

                // Cerrar el manejador de archivo
                fclose($remoteHandle);
                exit;
            } else {
                echo 'No se pudo acceder al archivo remoto.';
            }



            // dd($file);
            // header("Cache-Control: public");
            // header("Content-Description: File Transfer");
            // header("Content-Disposition: attachment; filename=$nombrefile");
            // header("Content-Type: application/xml");
            // header("Content-Transfer-Encoding: binary");


            // readfile($file);


            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

   public function actionDescargarEstiba($tipo,$idopcion,$lote, Request $request)
    {

        $idoc                   =   $lote;
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->get();
        $prefijocarperta        =   $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);
        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)
                                    ->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();

        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$lote.'\\'.basename($archivo->NOMBRE_ARCHIVO);

        //dd($file);

        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }


    public function actionDescargarContrato($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo_contrato($idordencompra,$prefijo);


        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_contrato_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarNotaCredito($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);


        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_credito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarPG($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {


        $idoc                   =   $this->funciones->decodificarmaestraprefijo_contrato($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_pg_idoc($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_pg_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($fedocumento->COD_EMPR);


        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$fedocumento->RUC_PROVEEDOR.'\\'.basename($archivo->NOMBRE_ARCHIVO);

        //dd($file);
        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarNotaDebito($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);


        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_debito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarLiquidacionCompraAnticipo($tipo,$idopcion,$linea, $prefijo, $idordenpago, Request $request)
    {

        $idop                   =   $this->funciones->decodificarmaestraprefijo($idordenpago,$prefijo);
        $ordenpago              =   $this->con_lista_comprobante_orden_pago_idoc_actual($idop);

        $idoc                   =   $ordenpago->COD_DOCUMENTO_CTBLE;
        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idop)->where('DOCUMENTO_ITEM','=',$linea)->first();        

        $prefijocarperta        =   $this->prefijo_empresa($ordenpago->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idop)->where('ACTIVO','=','1')->where('TIPO_ARCHIVO','=',$tipo)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordenpago->NRO_DOC.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarLiquidacionCompraAnticipoAnulado($tipo,$idopcion,$linea, $prefijo, $idordenpago, Request $request)
    {

        $idop                   =   $this->funciones->decodificarmaestraprefijo($idordenpago,$prefijo);
        $ordenpago              =   $this->con_lista_comprobante_orden_pago_idoc_actual($idop);

        $idoc                   =   $ordenpago->COD_DOCUMENTO_CTBLE;
        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idop)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idop)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($ordenpago->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idop)->where('TIPO_ARCHIVO','=',$tipo)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordenpago->NRO_DOC.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarContratoAnulado($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo_contrato($idordencompra,$prefijo);


        $ordencompra            =   $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_contrato_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('TIPO_ARCHIVO','=',$tipo)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarNotaCreditoAnulado($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);


        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_credito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('TIPO_ARCHIVO','=',$tipo)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarNotaDebitoAnulado($tipo,$idopcion,$linea, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);


        $ordencompra            =   $this->con_lista_cabecera_comprobante_nota_debito_idoc_actual($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_producto_comprobante_idoc($idoc);


        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        //dd($ordencompra);

        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);


        //dd($idoc);

        $archivo                =   Archivo::where('ID_DOCUMENTO','=',$idoc)->where('TIPO_ARCHIVO','=',$tipo)->where('ACTIVO','=','0')->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->first();
        $nombrearchivo          =   trim($archivo->NOMBRE_ARCHIVO);
        $nombrefile             =   basename($nombrearchivo);
        $file                   =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($archivo->NOMBRE_ARCHIVO);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarXML($idopcion, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $nombrearchivo  =   trim($fedocumento->ARCHIVO_XML);
        $nombrefile     =   basename($nombrearchivo);
        $file           =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($fedocumento->ARCHIVO_XML);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/xml");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarCDR($idopcion, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $nombrearchivo  =   trim($fedocumento->ARCHIVO_CDR);
        $nombrefile     =   basename($nombrearchivo);
        $file           =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($fedocumento->ARCHIVO_CDR);


        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/ZIP");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }


    public function actionDescargarPDF($idopcion, $prefijo, $idordencompra, Request $request)
    {

        $idoc                   =   $this->funciones->decodificarmaestraprefijo($idordencompra,$prefijo);
        $ordencompra            =   $this->con_lista_cabecera_comprobante_idoc($idoc);
        $detalleordencompra     =   $this->con_lista_detalle_comprobante_idoc($idoc);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $detallefedocumento     =   FeDetalleDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$fedocumento->DOCUMENTO_ITEM)->get();
        $prefijocarperta        =   $this->prefijo_empresa($ordencompra->COD_EMPR);

        $nombrearchivo  =   trim($fedocumento->ARCHIVO_PDF);
        $nombrefile     =   basename($nombrearchivo);
        $file           =   $this->pathFiles.'\\comprobantes\\'.$prefijocarperta.'\\'.$ordencompra->NRO_DOCUMENTO_CLIENTE.'\\'.basename($fedocumento->ARCHIVO_PDF);



        if(file_exists($file)){
            header("Cache-Control: public");
            header("Content-Description: File Transfer");
            header("Content-Disposition: attachment; filename=$nombrefile");
            header("Content-Type: application/pdf");
            header("Content-Transfer-Encoding: binary");
            readfile($file);
            exit;
        }else{
            dd('Documento no encontrado');
        }

    }

    public function actionDescargarArchivoDespachoOC($idDocumento, $despachoId, $tipoArchivo)
    {
        $archivo = DB::table('ARCHIVOS')
            ->where('ID_DOCUMENTO', $idDocumento)
            ->where('DESPACHO_ID', $despachoId)
            ->where('TIPO_ARCHIVO', $tipoArchivo)
            ->where('ACTIVO', 1)
            ->first();

        if (!$archivo || empty($archivo->URL_ARCHIVO)) {
            abort(404, 'Archivo no encontrado.');
        }

        $ruta = str_replace('\\', '/', $archivo->URL_ARCHIVO);
        if (!file_exists($ruta) && file_exists(base_path($ruta))) {
            $ruta = base_path($ruta);
        } elseif (!file_exists($ruta) && file_exists(public_path($ruta))) {
            $ruta = public_path($ruta);
        }

        if (is_readable($ruta)) {
            return response()->download($ruta, $archivo->NOMBRE_ARCHIVO);
        }

        $fileHandle = @fopen($ruta, 'rb');
        if ($fileHandle === false) {
            abort(404, 'No se puede leer el archivo: ' . $ruta);
        }

        return response()->stream(function () use ($fileHandle) {
            while (!feof($fileHandle)) {
                echo fread($fileHandle, 8192);
                ob_flush();
                flush();
            }
            fclose($fileHandle);
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $archivo->NOMBRE_ARCHIVO . '"',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'public',
            'Expires' => '0',
        ]);
    }

}

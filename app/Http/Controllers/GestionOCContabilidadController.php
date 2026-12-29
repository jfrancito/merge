<?php

namespace App\Http\Controllers;

use App\Modelos\CMPTipoCambio;
use App\Modelos\CONPeriodo;
use App\Modelos\STDTipoDocumento;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBCuentaContable;
use DateTime;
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
use App\Modelos\CMPOrden;
use App\Modelos\FeDocumentoHistorial;
use App\Modelos\SGDUsuario;
use App\Modelos\STDEmpresa;
use App\Modelos\STDTrabajador;
use App\Modelos\TESOperacionCaja;
use App\Modelos\CMPCategoria;
use App\Modelos\CMPDocAsociarCompra;
use App\Modelos\Archivo;
use App\Modelos\CMPDetalleProducto;
use App\Modelos\CMPDetalleProductoAF;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\FeRefAsoc;
use App\Modelos\FeDocumentoEntregableDetraccion;
use App\Modelos\ContratoAnticipo;
use App\Modelos\ContratoAnticipoDetalle;

use App\Modelos\WEBRol;

use App\Modelos\WEBCategoriaActivoFijo;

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
use App\Traits\UserTraits;
use App\Traits\GeneralesTraits;
use App\Traits\ComprobanteTraits;
use App\Traits\WhatsappTraits;


use PDO;
use Hashids;
use SplFileInfo;
use trendClass;
use Excel;

class GestionOCContabilidadController extends Controller
{
    use GeneralesTraits;
    use ComprobanteTraits;
    use WhatsappTraits;
    use UserTraits;

    public function actionListarPagoDetraccion($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        View::share('titulo','Lista Documentos para entrega');
        $cod_empresa    =   Session::get('usuario')->usuarioosiris_id;

        $fecha_inicio   =   $this->fecha_menos_diez_dias;
        $fecha_fin      =   $this->fecha_sin_hora;

        $empresa_id     =   Session::get('empresas')->COD_EMPR;
        $combo_empresa  =   $this->gn_combo_empresa_empresa($empresa_id);

        $banco_id       =   'BAM0000000000005';
        $arraybancos    =   DB::table('CMP.CATEGORIA')->whereIn('COD_CATEGORIA', ['BAM0000000000003', 'BAM0000000000001', 'BAM0000000000005'])->where('TXT_GRUPO','=','BANCOS_MERGE')->pluck('NOM_CATEGORIA','COD_CATEGORIA')->toArray();
        $combobancos    =   $arraybancos;

        $combo_moneda   =   $this->gn_generacion_combo_categoria('MONEDA','Seleccione moneda','');
        $moneda_id      =   'MON0000000000001';

        $combo_operacion   =   array('SI' => 'YA SE PAGO', 'NO' => 'NO SE PAGO') ;
        $operacion_id      =   'NO';


        $listadatos     =   $this->con_lista_cabecera_comprobante_entregable_detraccion($cod_empresa,$fecha_inicio,$fecha_fin,$empresa_id,$moneda_id,$operacion_id);
        $this->envio_detraccion_sunat();

        $entregable_sel =   FeDocumentoEntregableDetraccion::where('COD_CATEGORIA_ESTADO','=','ETM0000000000001')
                            ->where('COD_ESTADO','=','1')
                            ->where('SELECCION','=','1')
                            ->where('USUARIO_CREA','=',Session::get('usuario')->id)
                            ->where('COD_EMPRESA','=',Session::get('empresas')->COD_EMPR)
                            ->first();

        $funcion        =   $this;
        return View::make('entregadetraccion/listaentregadetracion',
                         [
                            'listadatos'        =>  $listadatos,
                            'entregable_sel'    =>  $entregable_sel,


                            'funcion'           =>  $funcion,
                            'idopcion'          =>  $idopcion,
                            'fecha_inicio'      =>  $fecha_inicio,
                            'combo_moneda'      =>  $combo_moneda,
                            'moneda_id'         =>  $moneda_id,

                            'fecha_fin'         =>  $fecha_fin,

                            'empresa_id'        =>  $empresa_id,
                            'combo_empresa'     =>  $combo_empresa,

                            'combo_operacion'   =>  $combo_operacion,
                            'operacion_id'      =>  $operacion_id,

                            'banco_id'          =>  $banco_id,
                            'combobancos'       =>  $combobancos,

                         ]);
    }

    public function actionListarAjaxBuscarDocumentoDetraccion(Request $request) {

        $fecha_inicio   =   $request['fecha_inicio'];
        $fecha_fin      =   $request['fecha_fin'];
        $empresa_id     =   $request['empresa_id'];
        $idopcion       =   $request['idopcion'];
        $moneda_id      =   $request['moneda_id'];
        $operacion_id   =   $request['operacion_id'];
        $banco_id        =   $request['banco_id'];
        $cod_empresa    =   Session::get('usuario')->usuarioosiris_id;
        $listadatos     =   $this->con_lista_cabecera_comprobante_entregable_detraccion($cod_empresa,$fecha_inicio,$fecha_fin,$empresa_id,$moneda_id,$operacion_id);
        //$this->envio_detraccion_sunat();
        $funcion        =   $this;
        $entregable_sel =   FeDocumentoEntregableDetraccion::where('COD_CATEGORIA_ESTADO','=','ETM0000000000001')
                                            ->where('COD_ESTADO','=','1')
                                            ->where('SELECCION','=','1')
                                            ->where('USUARIO_CREA','=',Session::get('usuario')->id)
                                            ->where('COD_EMPRESA','=',Session::get('empresas')->COD_EMPR)
                                            ->first();


        return View::make('entregadetraccion/ajax/mergelistadetraccion',
                         [
                            'fecha_inicio'          =>  $fecha_inicio,
                            'entregable_sel'        =>  $entregable_sel,
                            'fecha_fin'             =>  $fecha_fin,
                            'empresa_id'            =>  $empresa_id,
                            'idopcion'              =>  $idopcion,
                            'cod_empresa'           =>  $cod_empresa,
                            'listadatos'            =>  $listadatos,
                            'ajax'                  =>  true,
                            'operacion_id'            =>  $operacion_id,
                            'funcion'               =>  $funcion
                         ]);
    }

    public function actionEntregableModalDetalleFolioDetraccion(Request $request)
    {

        $idopcion               =   $request['idopcion'];
        $listadatos             =   FeDocumentoEntregableDetraccion::where('COD_CATEGORIA_ESTADO','=','ETM0000000000001')
                                    ->where('COD_ESTADO','=','1')
                                    ->where('USUARIO_CREA','=',Session::get('usuario')->id)
                                    ->where('COD_EMPRESA','=',Session::get('empresas')->COD_EMPR)
                                    ->get();

        $banco_id               =   'BAM0000000000005';
        $arraybancos            =   DB::table('CMP.CATEGORIA')
                                    ->whereIn('COD_CATEGORIA', ['BAM0000000000003', 'BAM0000000000001', 'BAM0000000000005'])
                                    ->where('TXT_GRUPO','=','BANCOS_MERGE')->pluck('NOM_CATEGORIA','COD_CATEGORIA')->toArray();

        $combobancos            =   $arraybancos;

        $combo_moneda           =   $this->gn_generacion_combo_categoria('MONEDA','Seleccione moneda','');
        $defecto_moneda         =   'MON0000000000001';

        $lfedocumento           =   array();
        $array_retencion        =   array();
        $mensaje                =   "";
        $funcion                =   $this;
        return View::make('entregadetraccion/modal/ajax/madetallefoliocreaciondetraccion',
                         [
                            'listadatos'        =>  $listadatos,
                            'lfedocumento'      =>  $lfedocumento,
                            'array_retencion'   =>  $array_retencion,
                            'mensaje'           =>  $mensaje,
                            'funcion'           =>  $funcion,
                            'idopcion'          =>  $idopcion,
                            'arraybancos'       =>  $arraybancos,
                            'combobancos'       =>  $combobancos,
                            'banco_id'          =>  $banco_id,
                            'combo_moneda'                  => $combo_moneda,
                            'defecto_moneda'                => $defecto_moneda,


                            'ajax'              =>  true,
                         ]);
    }

    public function actionEntregableCrearFolioEntregableDetraccion($idopcion,Request $request)
    {
        try{

            DB::beginTransaction();
            $banco_id                               =   $request['banco_id'];
            $moneda_id                              =   $request['moneda_id'];

            $glosa                                  =   $request['glosa'];
            $empresa_id                             =   Session::get('empresas')->COD_EMPR;
            $banco                                  =   CMPCategoria::where('COD_CATEGORIA','=',$banco_id)->first();
            $moneda                                 =   CMPCategoria::where('COD_CATEGORIA','=',$moneda_id)->first();

            $codigo                                 =   $this->funciones->generar_folio('FE_DOCUMENTO_ENTREGABLE_DETRACCION',8);
            $documento                              =   new FeDocumentoEntregableDetraccion;
            $documento->FOLIO                       =   $codigo;
            $documento->CAN_FOLIO                   =   0;
            $documento->COD_ESTADO                  =   1;
            $documento->USUARIO_CREA                =   Session::get('usuario')->id;
            $documento->FECHA_CREA                  =   $this->fechaactual;
            $documento->OPERACION                   =   '';
            $documento->COD_EMPRESA                 =   $empresa_id;
            $documento->COD_CATEGORIA_BANCO         =   $banco->COD_CATEGORIA;
            $documento->TXT_CATEGORIA_BANCO         =   $banco->NOM_CATEGORIA;

            $documento->COD_CATEGORIA_MONEDA        =   $moneda->COD_CATEGORIA;
            $documento->TXT_CATEGORIA_MONEDA        =   $moneda->NOM_CATEGORIA;

            $documento->COD_CATEGORIA_ESTADO        =   'ETM0000000000001';
            $documento->TXT_CATEGORIA_ESTADO        =   'GENERADO';
            $documento->SELECCION                   =   0;
            $documento->TXT_GLOSA                   =   $glosa;
            $documento->save();
            DB::commit();

            return Redirect::to('gestion-de-pago-detracciones/'.$idopcion)->with('bienhecho', 'Folio '.$codigo.' creado con exito');
        }catch(\Exception $ex){
            DB::rollback();
            return Redirect::to('gestion-de-pago-detracciones/'.$idopcion)->with('errorbd', $ex.' Ocurrio un error inesperado');
        }


    }

    public function actionEntregableSelectFolioPagoDetraccion(Request $request)
    {

        $data_folio             =   $request['data_folio'];
        FeDocumentoEntregableDetraccion::where('COD_CATEGORIA_ESTADO','=','ETM0000000000001')
                    ->where('COD_ESTADO','=','1')
                    ->where('USUARIO_CREA','=',Session::get('usuario')->id)
                    ->where('COD_EMPRESA','=',Session::get('empresas')->COD_EMPR)
                    ->update(
                        [
                            'SELECCION'=>0
                        ]
                    );

        $feentregable           =   FeDocumentoEntregableDetraccion::where('FOLIO','=',$data_folio)
                                    ->first();
        $feentregable->SELECCION = 1;
        $feentregable->save();
    }

    public function actionEntregableCrearFolioDetraccion(Request $request)
    {

        $check                  =   $request['check'];
        $id                     =   $request['id'];
        $folio_sel              =   $request['folio_sel'];
        $data                   =   array();
        $mensaje                =   "";
        $ope_ind                =   "0";
        $lote_ver               =   "";

        $entregable             =   FeDocumentoEntregableDetraccion::where('FOLIO','=',$folio_sel)
                                    ->first();
        $fedocumento_encontro   =   FeDocumento::where('ID_DOCUMENTO',$id)->first();

        if($check==1){

            //validacion si ya esta en otro folio
                //SI NO ESTA NULL O VACIO TIENE ALGO
            if (!empty($fedocumento_encontro->FOLIO_DETRACCION_RESERVA)) {
                $mensaje            =   "Este Documento ya tiene un folio asigando ".$fedocumento_encontro->FOLIO_DETRACCION_RESERVA;
                $ope_ind            =   "1";
            }

           //ver que sea del misma moneda
            $moneda = '';
            if($fedocumento_encontro->MONEDA == 'PEN'){
                $moneda = 'MON0000000000001';
            }
            if($fedocumento_encontro->MONEDA == 'USD'){
                $moneda = 'MON0000000000002';
            }
            if($moneda == ''){
                $ordencompra            =   VDetraccionesConPagos::where('ID_DOCUMENTO','=',$fedocumento_encontro->ID_DOCUMENTO)->first();
                if(count($ordencompra)>0){
                    $moneda = $ordencompra->COD_CATEGORIA_MONEDA;
                }
            }


            // if($entregable->COD_CATEGORIA_MONEDA != $moneda){
            //     $mensaje            =   "Este Documento esta asiganado a otra MONEDA";
            //     $ope_ind            =   "1";
            // }



        }


        if($ope_ind=="0"){

            if($check==1){

                FeDocumento::where('ID_DOCUMENTO','=',$fedocumento_encontro->ID_DOCUMENTO)
                            ->update(
                                [
                                    'FOLIO_DETRACCION_RESERVA'=>$folio_sel
                                ]
                            );

                $operaciones =  DB::table('FE_DOCUMENTO')
                                ->where('FOLIO_DETRACCION_RESERVA','=',$folio_sel)
                                ->pluck('OPERACION') // Obtiene solo la columna OPERACION como array
                                ->unique() // Elimina duplicados
                                ->implode(', ');
                $fedocumentos =  FeDocumento::where('FOLIO_DETRACCION_RESERVA','=',$folio_sel)->get();
                FeDocumentoEntregableDetraccion::where('FOLIO','=',$folio_sel)
                            ->update(
                                [
                                    'CAN_FOLIO'=>count($fedocumentos),
                                    'OPERACION'=>$operaciones
                                ]
                            );
                $lote_ver               =   $entregable->FOLIO . ' ('.count($fedocumentos).')';

            }else{

                FeDocumento::where('ID_DOCUMENTO','=',$fedocumento_encontro->ID_DOCUMENTO)
                            ->update(
                                [
                                    'FOLIO_DETRACCION_RESERVA'=>''
                                ]
                            );

                $operaciones =  DB::table('FE_DOCUMENTO')
                                ->where('FOLIO_DETRACCION_RESERVA','=',$folio_sel)
                                ->pluck('OPERACION') // Obtiene solo la columna OPERACION como array
                                ->unique() // Elimina duplicados
                                ->implode(', ');

                $fedocumentos =  FeDocumento::where('FOLIO_DETRACCION_RESERVA','=',$folio_sel)->get();
                FeDocumentoEntregableDetraccion::where('FOLIO','=',$folio_sel)
                            ->update(
                                [
                                    'CAN_FOLIO'=>count($fedocumentos),
                                    'OPERACION'=>$operaciones
                                ]
                            );
                $lote_ver               =   $entregable->FOLIO . ' ('.count($fedocumentos).')';

            }

            $mensaje                =   "Este Documento tiene que ser de un contrato";
            $data                   =   [
                                            'mensaje'   => $mensaje,
                                            'lote_ver'  => $lote_ver,
                                            'check'     => $check,
                                            'ope_ind'   => $ope_ind
                                        ];

        }else{

            $data                   =   [
                                            'mensaje'   => $mensaje,
                                            'lote_ver'  => $lote_ver,
                                            'check'     => $check,
                                            'ope_ind'   => $ope_ind
                                        ];


        }

        return response()->json($data); // Enviar la respuesta como JSON


    }


    public function actionEntregableDetalleFolioPagoDetraccion(Request $request)
    {
        $data_folio             =   $request['data_folio'];
        //dd($data_folio);

        $lfedocumento           =   FeDocumento::where('FOLIO_DETRACCION_RESERVA','=',$data_folio)->orderby('RZ_PROVEEDOR','asc')->get();
        $mensaje                =   "No hay ningun cambio en sus documentos";
        $entregagle_a           =   FeDocumentoEntregableDetraccion::where('FOLIO','=',$data_folio)->first();
        $funcion                =   $this;
        return View::make('entregadetraccion/modal/ajax/mdetallefolio',
                         [
                            'lfedocumento'      =>  $lfedocumento,
                            'data_folio'        =>  $data_folio,
                            'entregagle_a'      =>  $entregagle_a,
                            'mensaje'           =>  $mensaje,
                            'funcion'           =>  $funcion
                         ]);
    }

    public function actionEntregableGuardarFolioEntregableDetraccion($idopcion,Request $request)
    {
        try{
            DB::beginTransaction();
            $folio                                  =   $request['folio'];
            $glosa_g                                =   $request['glosa_g'];

            FeDocumentoEntregableDetraccion::where('FOLIO','=',$folio)
                        ->update(
                            [
                                'SELECCION'=>0,
                                'FEC_PAGO'=>$this->fecha_sin_hora,
                                'TXT_GLOSA'=>$glosa_g,
                                'COD_CATEGORIA_ESTADO'=>'ETM0000000000005',
                                'TXT_CATEGORIA_ESTADO'=>'APROBADO',
                                'USUARIO_MOD'=>Session::get('usuario')->id,
                                'FECHA_MOD'=>$this->fechaactual
                            ]
                        );
            FeDocumento::where('FOLIO_DETRACCION_RESERVA',$folio)
                        ->update(
                            [
                                'FOLIO_DETRACCION'=>$folio
                            ]
                        );

            DB::commit();
            return Redirect::to('gestion-de-pago-detracciones/'.$idopcion)->with('bienhecho', 'Folio '.$folio.' aprobado con exito');
        }catch(\Exception $ex){
            DB::rollback();
            return Redirect::to('gestion-de-pago-detracciones/'.$idopcion)->with('errorbd', $ex.' Ocurrio un error inesperado');
        }
    }

    public function actionEntregableExtornoFolioPagoDetraccion(Request $request)
    {

        $data_folio             =   $request['data_folio'];
        FeDocumentoEntregableDetraccion::where('FOLIO','=',$data_folio)
                    ->update(
                        [
                            'COD_ESTADO'=>0,
                            'COD_CATEGORIA_ESTADO'=>'ETM0000000000006',
                            'TXT_CATEGORIA_ESTADO'=>'RECHAZADO'
                        ]
                    );
        FeDocumento::where('FOLIO_DETRACCION_RESERVA','=',$data_folio)
                    ->update(
                        [
                            'FOLIO_DETRACCION_RESERVA'=>''
                        ]
                    );
    }

    public function actionListarEntregaDocumentoFolioDetraccion($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        View::share('titulo','Lista de Folio de Documentos');
        $cod_empresa    =   Session::get('usuario')->usuarioosiris_id;
        $empresa_id     =   Session::get('empresas')->COD_EMPR;
        $rol            =   WEBRol::where('id','=',Session::get('usuario')->rol_id)->first();
        $listadatos     =   FeDocumentoEntregableDetraccion::join('users','users.id','=','FE_DOCUMENTO_ENTREGABLE_DETRACCION.USUARIO_CREA')
                            ->where('COD_EMPRESA','=',$empresa_id)
                            ->where('COD_ESTADO','=','1')
                            ->where('COD_CATEGORIA_ESTADO','=','ETM0000000000005')
                            ->orderBy('FE_DOCUMENTO_ENTREGABLE_DETRACCION.FECHA_CREA','DESC')
                            ->get();

        $funcion        =   $this;
        return View::make('entregadetraccion/listaentregadocumentofoliodetraccion',
                         [
                            'listadatos'        =>  $listadatos,
                            'funcion'           =>  $funcion,
                            'idopcion'          =>  $idopcion,
                         ]);
    }



    public function actionDescargarDocumentoFolioDetraccion($folio_codigo)
    {

        $folio                  =   FeDocumentoEntregableDetraccion::join('users','users.id','=','FE_DOCUMENTO_ENTREGABLE_DETRACCION.USUARIO_CREA')
                                    ->where('FOLIO','=',$folio_codigo)->first();

        $listadatossolesotro    =   array();
        $listadatosdolarotro    =   array();
        $listadatossoles    =   $this->con_lista_cabecera_comprobante_entregable_modal_moneda_detraccion($folio->FOLIO,'MON0000000000001');
        //COD_CATEGORIA_MONEDA
        $operacion_id           =   $folio->OPERACION;
        $empresa                =    STDEmpresa::where('COD_EMPR','=',$folio->COD_EMPRESA)->first();
        $titulo                 =   'FOLIO('.$folio_codigo.') '.$empresa->NOM_EMPR;
        $funcion                =   $this;

        Excel::create($titulo, function($excel) use ($listadatossoles,$listadatossolesotro,$listadatosdolarotro,$operacion_id,$funcion,$folio,$empresa) {

            if($folio->COD_CATEGORIA_MONEDA=='MON0000000000001' or $folio->COD_CATEGORIA_MONEDA==''){


                $excel->sheet('Soles', function($sheet) use ($listadatossoles,$listadatossolesotro,$operacion_id,$funcion,$folio,$empresa){

                    $sheet->setSelectedCells('C1');

                    $sheet->setWidth('A', 8);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 40);
                    $sheet->setWidth('E', 40);
                    $sheet->setWidth('F', 30);
                    $sheet->setWidth('G', 30);
                    $sheet->setWidth('H', 30);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 20);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 30);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);


                    $sheet->mergeCells('B2:C2');
                    $sheet->mergeCells('B3:C3');
                    $sheet->mergeCells('B4:C4');
                    $sheet->mergeCells('B5:C5');
                    $sheet->mergeCells('B6:C6');
                    $sheet->mergeCells('B7:C7');

                    $sheet->cell('A1', function($cell) {
                                $cell->setFontColor('#FFFFFF');   // Texto blanco
                            });

                    $sheet->loadView('entregadetraccion/excel/eentregabledetraccion')->with('listadatos',$listadatossoles)
                                                                          ->with('listadatosotro',$listadatossolesotro)
                                                                          ->with('funcion',$funcion)
                                                                          ->with('folio',$folio)
                                                                          ->with('empresa',$empresa)
                                                                          ->with('simbolo','S/.')
                                                                          ->with('operacion_id',$operacion_id);
                });
            }

        })->setActiveSheetIndex(0)->export('xls');


    }
    public function actionDescargarDocumentoFolioDetraccionReserva($folio_codigo)
    {

        $folio                  =   FeDocumentoEntregableDetraccion::join('users','users.id','=','FE_DOCUMENTO_ENTREGABLE_DETRACCION.USUARIO_CREA')
                                    ->where('FOLIO','=',$folio_codigo)->first();

        $listadatossolesotro    =   array();
        $listadatosdolarotro    =   array();
        $listadatossoles    =   $this->con_lista_cabecera_comprobante_entregable_modal_moneda_detraccion_reserva($folio->FOLIO,'MON0000000000001');
        //COD_CATEGORIA_MONEDA
        $operacion_id           =   $folio->OPERACION;
        $empresa                =    STDEmpresa::where('COD_EMPR','=',$folio->COD_EMPRESA)->first();
        $titulo                 =   'FOLIO('.$folio_codigo.') '.$empresa->NOM_EMPR;
        $funcion                =   $this;

        Excel::create($titulo, function($excel) use ($listadatossoles,$listadatossolesotro,$listadatosdolarotro,$operacion_id,$funcion,$folio,$empresa) {

            if($folio->COD_CATEGORIA_MONEDA=='MON0000000000001' or $folio->COD_CATEGORIA_MONEDA==''){


                $excel->sheet('Soles', function($sheet) use ($listadatossoles,$listadatossolesotro,$operacion_id,$funcion,$folio,$empresa){

                    $sheet->setSelectedCells('C1');

                    $sheet->setWidth('A', 8);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 40);
                    $sheet->setWidth('G', 30);
                    $sheet->setWidth('H', 30);
                    $sheet->setWidth('I', 30);
                    $sheet->setWidth('J', 20);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 30);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);


                    $sheet->mergeCells('B2:C2');
                    $sheet->mergeCells('B3:C3');
                    $sheet->mergeCells('B4:C4');
                    $sheet->mergeCells('B5:C5');
                    $sheet->mergeCells('B6:C6');
                    $sheet->mergeCells('B7:C7');

                    $sheet->cell('A1', function($cell) {
                                $cell->setFontColor('#FFFFFF');   // Texto blanco
                            });

                    $sheet->loadView('entregadetraccion/excel/eentregabledetraccionreserva')->with('listadatos',$listadatossoles)
                                                                          ->with('listadatosotro',$listadatossolesotro)
                                                                          ->with('funcion',$funcion)
                                                                          ->with('folio',$folio)
                                                                          ->with('empresa',$empresa)
                                                                          ->with('simbolo','S/.')
                                                                          ->with('operacion_id',$operacion_id);
                });
            }

        })->setActiveSheetIndex(0)->export('xls');


    }

    public function actionDescargarDocumentoFolioDetraccionMacro($folio_codigo)
    {

        $folio                  =   FeDocumentoEntregableDetraccion::join('users','users.id','=','FE_DOCUMENTO_ENTREGABLE_DETRACCION.USUARIO_CREA')
                                    ->where('FOLIO','=',$folio_codigo)->first();

        $listadatossolesotro    =   array();
        $listadatosdolarotro    =   array();
        $listadatossoles    =   $this->con_lista_cabecera_comprobante_entregable_modal_moneda_detraccion($folio->FOLIO,'MON0000000000001');
        //COD_CATEGORIA_MONEDA
        $operacion_id           =   $folio->OPERACION;
        $empresa                =    STDEmpresa::where('COD_EMPR','=',$folio->COD_EMPRESA)->first();
        $titulo                 =   'FOLIO MACRO ('.$folio_codigo.') '.$empresa->NOM_EMPR;
        $funcion                =   $this;

        Excel::create($titulo, function($excel) use ($listadatossoles,$listadatossolesotro,$listadatosdolarotro,$operacion_id,$funcion,$folio,$empresa) {

            if($folio->COD_CATEGORIA_MONEDA=='MON0000000000001' or $folio->COD_CATEGORIA_MONEDA==''){


                $excel->sheet('MACRO', function($sheet) use ($listadatossoles,$listadatossolesotro,$operacion_id,$funcion,$folio,$empresa){

                    $sheet->loadView('entregadetraccion/excel/eentregabledetraccionmacro')->with('listadatos',$listadatossoles)
                                                                          ->with('listadatosotro',$listadatossolesotro)
                                                                          ->with('funcion',$funcion)
                                                                          ->with('folio',$folio)
                                                                          ->with('empresa',$empresa)
                                                                          ->with('simbolo','S/.')
                                                                          ->with('operacion_id',$operacion_id);
                });
            }

        })->setActiveSheetIndex(0)->export('xls');


    }


    public function actionListarComprobanteContabilidad($idopcion, Request $request)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Lista comprobantes por aprobar (Contabilidad)');
        $cod_empresa = Session::get('usuario')->usuarioosiris_id;
        //falta usuario contacto
        $operacion_id = 'ORDEN_COMPRA';
        //$operacion_id       =   'DOCUMENTO_INTERNO_PRODUCCION';

        $tab_id = 'oc';
        //$combo_operacion    =   array('ORDEN_COMPRA' => 'ORDEN COMPRA','CONTRATO' => 'CONTRATO','ESTIBA' => 'ESTIBA');

        $combo_operacion = array('ORDEN_COMPRA' => 'ORDEN COMPRA',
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

        if (isset($request['operacion_id'])) {
            $operacion_id = $request['operacion_id'];
        }
        if (Session::has('operacion_id')) {
            $operacion_id = Session::get('operacion_id');
        }
        if (isset($request['tab_id'])) {
            $tab_id = $request['tab_id'];
        }

        $array_canjes = $this->con_array_canjes();

        if ($operacion_id == 'ORDEN_COMPRA') {
            $listadatos = $this->con_lista_cabecera_comprobante_total_cont($cod_empresa);
            $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_obs($cod_empresa);
            $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_obs_levantadas($cod_empresa);
        } else {

            if ($operacion_id == 'ORDEN_COMPRA_ANTICIPO') {
                $listadatos = $this->con_lista_cabecera_comprobante_oca_total_cont($cod_empresa);
                $listadatos_obs = $this->con_lista_cabecera_comprobante_oca_total_cont_obs($cod_empresa);
                $listadatos_obs_le = $this->con_lista_cabecera_comprobante_oca_total_cont_obs_levantadas($cod_empresa);
            } else {

                if ($operacion_id == 'CONTRATO_ANTICIPO') {
                    $listadatos = $this->con_lista_cabecera_comprobante_contrato_total_cont($cod_empresa);
                    $listadatos_obs = $this->con_lista_cabecera_comprobante_contratoa_total_cont_obs($cod_empresa);
                    $listadatos_obs_le = $this->con_lista_cabecera_comprobante_contratoa_total_cont_obs_levantadas($cod_empresa);
                } else {
                    if ($operacion_id == 'CONTRATO') {
                        $listadatos = $this->con_lista_cabecera_comprobante_total_cont_contrato($cod_empresa);
                        $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_contrato_obs($cod_empresa);
                        $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_contrato_levantadas($cod_empresa);
                    } else if ($operacion_id == 'CONTRATO_INTERMEDIO') {
                        $listadatos = $this->con_lista_cabecera_comprobante_total_cont_contrato_intermedio($cod_empresa, $operacion_id);
                        $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_contrato_intermedio_obs($cod_empresa, $operacion_id);
                        $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_contrato_intermedio_levantadas($cod_empresa, $operacion_id);
                    } else {
                        if ($operacion_id == 'NOTA_CREDITO') {
                            $listadatos = $this->con_lista_cabecera_comprobante_total_cont_nota_credito($cod_empresa);
                            $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_nota_credito_obs($cod_empresa);
                            $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_nota_credito_levantadas($cod_empresa);
                        } else {
                            if ($operacion_id == 'NOTA_DEBITO') {
                                $listadatos = $this->con_lista_cabecera_comprobante_total_cont_nota_debito($cod_empresa);
                                $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_nota_debito_obs($cod_empresa);
                                $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_nota_debito_levantadas($cod_empresa);
                            } else {
                                if ($operacion_id == 'PROVISION_GASTO') {
                                    $listadatos = $this->con_lista_cabecera_comprobante_total_cont_pg($cod_empresa);
                                    $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_pg_obs($cod_empresa);
                                    $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_pg_levantadas($cod_empresa);
                                } else {

                                    if ($operacion_id == 'LIQUIDACION_COMPRA_ANTICIPO') {
                                        $listadatos = $this->con_lista_cabecera_comprobante_total_con_liquidacion_compra_anticipo($cod_empresa);
                                        $listadatos_obs = $this->con_lista_cabecera_comprobante_total_con_liquidacion_compra_anticipo_obs($cod_empresa);
                                        $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_con_liquidacion_compra_anticipo_obs_levantadas($cod_empresa);
                                    } else {

                                        if ($operacion_id == 'DOCUMENTO_INTERNO_COMPRA') {
                                            $listadatos = $this->con_lista_cabecera_comprobante_total_cont_estiba_dic($cod_empresa, $operacion_id);
                                            $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_estiba_obs_dic($cod_empresa, $operacion_id);
                                            $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_estiba_levantadas_dic($cod_empresa, $operacion_id);
                                        } else {
                                            if ($operacion_id == 'COMISION') {

                                                $listadatos = $this->con_lista_cabecera_comprobante_total_cont_estiba($cod_empresa, $operacion_id);
                                                $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_estiba_obs($cod_empresa, $operacion_id);
                                                $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_estiba_levantadas($cod_empresa, $operacion_id);
                                            } else {
                                                $array_canjes = $this->con_array_canjes();
                                                if (in_array($operacion_id, $array_canjes)) {
                                                    $listadatos = $this->con_lista_cabecera_comprobante_total_cont_estiba($cod_empresa, $operacion_id);
                                                    $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_estiba_obs($cod_empresa, $operacion_id);
                                                    $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_estiba_levantadas($cod_empresa, $operacion_id);
                                                }
                                            }

                                        }
                                    }
                                }

                            }
                        }
                    }
                }
            }

        }
        $funcion = $this;

        return View::make('comprobante/listacontabilidad',
            [
                'listadatos' => $listadatos,
                'listadatos_obs' => $listadatos_obs,
                'listadatos_obs_le' => $listadatos_obs_le,
                'tab_id' => $tab_id,
                'funcion' => $funcion,
                'operacion_id' => $operacion_id,
                'combo_operacion' => $combo_operacion,
                'idopcion' => $idopcion,
            ]);
    }


    public function actionListarAjaxBuscarDocumentoContabilidad(Request $request)
    {

        $operacion_id = $request['operacion_id'];
        $idopcion = $request['idopcion'];

        $tab_id = 'oc';

        $cod_empresa = Session::get('usuario')->usuarioosiris_id;
        if ($operacion_id == 'ORDEN_COMPRA') {
            $listadatos = $this->con_lista_cabecera_comprobante_total_cont($cod_empresa);
            $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_obs($cod_empresa);
            $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_obs_levantadas($cod_empresa);
        } else {

            if ($operacion_id == 'ORDEN_COMPRA_ANTICIPO') {
                $listadatos = $this->con_lista_cabecera_comprobante_oca_total_cont($cod_empresa);
                $listadatos_obs = $this->con_lista_cabecera_comprobante_oca_total_cont_obs($cod_empresa);
                $listadatos_obs_le = $this->con_lista_cabecera_comprobante_oca_total_cont_obs_levantadas($cod_empresa);
            } else {

                if ($operacion_id == 'CONTRATO_ANTICIPO') {
                    $listadatos = $this->con_lista_cabecera_comprobante_contrato_total_cont($cod_empresa);
                    $listadatos_obs = $this->con_lista_cabecera_comprobante_contratoa_total_cont_obs($cod_empresa);
                    $listadatos_obs_le = $this->con_lista_cabecera_comprobante_contratoa_total_cont_obs_levantadas($cod_empresa);
                }else{
                if ($operacion_id == 'CONTRATO') {
                    $listadatos = $this->con_lista_cabecera_comprobante_total_cont_contrato($cod_empresa);
                    $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_contrato_obs($cod_empresa);
                    $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_contrato_levantadas($cod_empresa);
                } else if ($operacion_id == 'CONTRATO_INTERMEDIO') {
                    $listadatos = $this->con_lista_cabecera_comprobante_total_cont_contrato_intermedio($cod_empresa, $operacion_id);
                    $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_contrato_intermedio_obs($cod_empresa, $operacion_id);
                    $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_contrato_intermedio_levantadas($cod_empresa, $operacion_id);
                } else {

                    if ($operacion_id == 'LIQUIDACION_COMPRA_ANTICIPO') {
                        $listadatos = $this->con_lista_cabecera_comprobante_total_con_liquidacion_compra_anticipo($cod_empresa);
                        $listadatos_obs = $this->con_lista_cabecera_comprobante_total_con_liquidacion_compra_anticipo_obs($cod_empresa);
                        $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_con_liquidacion_compra_anticipo_obs_levantadas($cod_empresa);
                    } else {

                        if ($operacion_id == 'NOTA_CREDITO') {
                            $listadatos = $this->con_lista_cabecera_comprobante_total_cont_nota_credito($cod_empresa);
                            $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_nota_credito_obs($cod_empresa);
                            $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_nota_credito_levantadas($cod_empresa);
                        } else {
                            if ($operacion_id == 'NOTA_DEBITO') {
                                $listadatos = $this->con_lista_cabecera_comprobante_total_cont_nota_debito($cod_empresa);
                                $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_nota_debito_obs($cod_empresa);
                                $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_nota_debito_levantadas($cod_empresa);
                            } else {

                                if ($operacion_id == 'PROVISION_GASTO') {
                                    $listadatos = $this->con_lista_cabecera_comprobante_total_cont_pg($cod_empresa);
                                    $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_pg_obs($cod_empresa);
                                    $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_pg_levantadas($cod_empresa);
                                } else {


                                    if ($operacion_id == 'DOCUMENTO_INTERNO_COMPRA') {
                                        $listadatos = $this->con_lista_cabecera_comprobante_total_cont_estiba_dic($cod_empresa, $operacion_id);
                                        $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_estiba_obs_dic($cod_empresa, $operacion_id);
                                        $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_estiba_levantadas_dic($cod_empresa, $operacion_id);
                                    } else {


                                        if ($operacion_id == 'COMISION') {

                                            $listadatos = $this->con_lista_cabecera_comprobante_total_cont_estiba($cod_empresa, $operacion_id);
                                            $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_estiba_obs($cod_empresa, $operacion_id);
                                            $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_estiba_levantadas($cod_empresa, $operacion_id);
                                        } else {
                                            $array_canjes = $this->con_array_canjes();
                                            if (in_array($operacion_id, $array_canjes)) {
                                                $listadatos = $this->con_lista_cabecera_comprobante_total_cont_estiba($cod_empresa, $operacion_id);
                                                $listadatos_obs = $this->con_lista_cabecera_comprobante_total_cont_estiba_obs($cod_empresa, $operacion_id);
                                                $listadatos_obs_le = $this->con_lista_cabecera_comprobante_total_cont_estiba_levantadas($cod_empresa, $operacion_id);
                                            }
                                        }




                                    }





                                }

                            }
                        }

                    }

                }
                }


            }

        }

        $procedencia = 'ADM';
        $funcion = $this;
        return View::make('comprobante/ajax/mergelistacontabilidad',
            [
                'operacion_id' => $operacion_id,
                'idopcion' => $idopcion,
                'tab_id' => $tab_id,
                'cod_empresa' => $cod_empresa,
                'listadatos' => $listadatos,
                'listadatos_obs' => $listadatos_obs,
                'listadatos_obs_le' => $listadatos_obs_le,
                'procedencia' => $procedencia,
                'ajax' => true,
                'funcion' => $funcion
            ]);
    }


    /**
     * Valida la generación completa de destinos (clase 9/79) y balance (Debe == Haber) del asiento.
     * Si no cumple las condiciones de integridad, lanza una excepción para forzar rollback inmediato.
     *
     * @param string $codAsiento
     * @param string|null $anio
     * @throws \Exception
     */
    private function validarYGenerarDestinosYBalanceAsiento($codAsiento, $anio = null)
    {
        if (empty($codAsiento) || trim($codAsiento) === '') {
            throw new \Exception('Error al generar la cabecera del asiento. Código de asiento vacío o nulo. La operación fue revertida.');
        }

        $anioProceso = !empty($anio) ? $anio : $this->anio;
        $codEmpresa = Session::get('empresas')->COD_EMPR;
        $codUsuario = Session::get('usuario')->id;

        // Generar destinos y calcular totales
        $this->generar_destinos_compras($anioProceso, $codEmpresa, $codAsiento, '', $codUsuario);
        $this->gn_generar_total_asientos($codAsiento);
        $this->calcular_totales_compras($codAsiento);

        // 1. HARDENING: Verificar destinos para movimientos de clase 6 que los requieran
        $tieneMovimientosClase6 = DB::table(DB::raw('WEB.asientomovimientos WITH (NOLOCK)'))
            ->where('COD_ASIENTO', $codAsiento)
            ->where('COD_ESTADO', 1)
            ->where('IND_PRODUCTO', '<>', 2)
            ->where(DB::raw('TXT_CUENTA_CONTABLE'), 'like', '6%')
            ->whereExists(function ($q) {
                $q->from(DB::raw('WEB.cuentacontables cta WITH (NOLOCK)'))
                  ->whereColumn('cta.id', DB::raw('WEB.asientomovimientos.COD_CUENTA_CONTABLE'))
                  ->where(DB::raw("ISNULL(cta.cuenta_contable_transferencia_debe,'')"), '<>', '')
                  ->where(DB::raw("ISNULL(cta.cuenta_contable_transferencia_haber,'')"), '<>', '')
                  ->where('cta.transferencia_debe_porcentaje', '>', 0);
            })
            ->count();

        $destinosGenerados = DB::table(DB::raw('WEB.asientomovimientos WITH (NOLOCK)'))
            ->where('COD_ASIENTO', $codAsiento)
            ->where('COD_ESTADO', 1)
            ->where('IND_PRODUCTO', 2)
            ->count();

        if ($tieneMovimientosClase6 > 0 && $destinosGenerados === 0) {
            throw new \Exception('Error al generar los asientos de destino (clase 9/79). El asiento tiene movimientos de clase 6 que requieren destino pero no se generaron. Verifique la configuración de cuentas contables o reintente. La operación fue revertida.');
        }

        // 2. HARDENING: Verificar balance Debe == Haber en asientos que lo requieran
        $cabAsiento = WEBAsiento::where('COD_ASIENTO', $codAsiento)->where('COD_ESTADO', 1)->first();
        $tipoAsientoActual = $cabAsiento ? trim($cabAsiento->COD_CATEGORIA_TIPO_ASIENTO) : '';
        $tiposQueRequierenBalance = ['TAS0000000000004', 'TAS0000000000003'];

        // Si es diario pero con glosa de deducción / anticipo con 2 movimientos, también debe estar cuadrado
        $esDiarioAnticipo = ($tipoAsientoActual === 'TAS0000000000007' && (stripos($cabAsiento->TXT_GLOSA ?? '', 'DEDUCCION') !== false || stripos($cabAsiento->TXT_GLOSA ?? '', 'ANTICIPO') !== false));
        if (in_array($tipoAsientoActual, $tiposQueRequierenBalance) || $esDiarioAnticipo) {
            $totalesCheck = DB::table(DB::raw('WEB.asientomovimientos WITH (NOLOCK)'))
                ->where('COD_ASIENTO', $codAsiento)
                ->where('COD_ESTADO', 1)
                ->selectRaw('SUM(CAN_DEBE_MN) as total_debe, SUM(CAN_HABER_MN) as total_haber')
                ->first();

            $totalDebe  = (float)($totalesCheck->total_debe  ?? 0);
            $totalHaber = (float)($totalesCheck->total_haber ?? 0);

            if (abs($totalDebe - $totalHaber) > 0.01) {
                throw new \Exception(
                    'El asiento generado está descuadrado ' 
                    . '(Debe MN: ' . number_format($totalDebe, 4) . ', ' 
                    . 'Haber MN: ' . number_format($totalHaber, 4) . '). ' 
                    . 'La operación fue revertida automáticamente.'
                );
            }
        }
    }

    /**
     * Formatea el mensaje de error detectando códigos de SQL Server (deadlock 1205, timeout 1222, red -2)
     * para proporcionar una retroalimentación clara y amigable al usuario contable.
     *
     * @param \Exception $ex
     * @return string
     */
    private function formatearMensajeErrorAsiento(\Exception $ex)
    {
        $codigoError = 0;
        $mensajeRaw  = $ex->getMessage();
        if ($ex instanceof \PDOException || $ex->getPrevious() instanceof \PDOException) {
            $pdoEx = ($ex instanceof \PDOException) ? $ex : $ex->getPrevious();
            $codigoError = (int)($pdoEx->errorInfo[1] ?? 0);
        }

        if ($codigoError === 1205) {
            return 'CONFLICTO DE CONCURRENCIA (DEADLOCK): Otro proceso bloqueó la operación. La transacción fue revertida automáticamente. Por favor, reintente en unos segundos.';
        } elseif ($codigoError === 1222) {
            return 'TIEMPO DE ESPERA AGOTADO: La tabla está siendo utilizada por otro proceso. La transacción fue revertida automáticamente. Por favor, reintente en unos segundos.';
        } elseif ($codigoError === -2 || stripos($mensajeRaw, 'timeout') !== false || stripos($mensajeRaw, 'connection') !== false) {
            return 'ERROR DE CONEXIÓN O TIMEOUT: No se pudo completar la operación con el servidor. La transacción fue revertida automáticamente. Verifique la conexión y reintente.';
        } else {
            return 'ERROR AL REGISTRAR ASIENTO: ' . $mensajeRaw;
        }
    }

    public function actionAprobarContabilidadLiquidacionCompraAnticipo($idopcion, $linea, $prefijo, $idordenpago, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idop = $this->funciones->decodificarmaestraprefijo($idordenpago, $prefijo);
        $ordenpago = $this->con_lista_comprobante_orden_pago_idoc_actual($idop);

        $idoc = $ordenpago->COD_DOCUMENTO_CTBLE;
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idoc);

        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar  Comprobante');

        $id_autorizacion = $ordenpago->COD_AUTORIZACION;
        $contrato_pago = DB::table('CONTRATO_PAGO')
            ->where('ID_AUTORIZACION', '=', $id_autorizacion)
            ->where('ACTIVO', '=', 1)
            ->first();

        $fecha_entrega_c = '';
        $peso_entrega_c = 0;
        $contrato_anticipo = array();
        $detalles_contrato = array();
        $pagos_contrato = array();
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

        if ($_POST) {

            try {

                DB::beginTransaction();

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $fedocumento_ap = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->where('COD_ESTADO', '<>', 'ETM0000000000004')->first();
                if ($fedocumento_ap) {
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }


                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $linea)->first();

                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }


                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                }

                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($ordenpago->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $ordenpago->NRO_DOC;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $ordenpago->COD_AUTORIZACION;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                    }
                }


                FeDocumento::where('ID_DOCUMENTO', $idop)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADO',
                            'IND_CONTABILIDAD_APRO'=>'1',
                            'ind_email_clap' => 0,
                            'fecha_ap' => $this->fechaactual,
                            'usuario_ap' => Session::get('usuario')->id
                        ]
                    );


                //esto pasar para contabilidad
                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                DB::commit();

                Session::flash('operacion_id', 'LIQUIDACION_COMPRA_ANTICIPO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $idoc . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'LIQUIDACION_COMPRA_ANTICIPO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }

        } else {

            $detalleordencompra = $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();



            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idop)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();

            $archivos = $this->lista_archivos_total($idop, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idop, $fedocumento->DOCUMENTO_ITEM);


            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idop)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();


            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            if ($fedocumento->TXT_INGRESO_LIQ == 'SI') {
                $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                    ->where('COD_ESTADO', '=', 1)
                    ->whereIn('COD_CATEGORIA', ['DCC0000000000039', 'DCC0000000000040', 'DCC0000000000041', 'DCC0000000000044', 'DCC0000000000045', 'DCC0000000000049'])
                    ->get();
            } else {
                if ($ordenpago->COD_CENTRO == 'CEN0000000000004' || $ordenpago->COD_CENTRO == 'CEN0000000000006') { //rioja o bellavista
                    $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                        ->where('COD_ESTADO', '=', 1)
                        ->whereIn('COD_CATEGORIA', ['DCC0000000000041', 'DCC0000000000044', 'DCC0000000000045', 'DCC0000000000046', 'DCC0000000000049'])
                        ->get();
                } else {
                    $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                        ->where('COD_ESTADO', '=', 1)
                        ->whereIn('COD_CATEGORIA', ['DCC0000000000041', 'DCC0000000000044', 'DCC0000000000045', 'DCC0000000000049'])
                        ->get();
                }
            }

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idop)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //Archivo multiple


            // Construir el array de URLs
            $initialPreview = [];
            foreach ($archivospdf as $archivo) {
                $initialPreview[] = route('serve-fileliquidacioncompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO]);
            }
            $initialPreviewConfig = [];
            foreach ($archivospdf as $key => $archivo) {
                $initialPreviewConfig[] = [
                    'type' => "pdf",
                    'caption' => $archivo->NOMBRE_ARCHIVO,
                    'downloadUrl' => route('serve-fileliquidacioncompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO])
                ];
            }

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            //dd($initialPreviewConfig);

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconliquidacioncompraanticipo',
                [
                    'fedocumento' => $fedocumento,
                    'ordenpago' => $ordenpago,
                    'ordencompra' => $ordencompra,
                    'initialPreview' => json_encode($initialPreview),
                    'initialPreviewConfig' => json_encode($initialPreviewConfig),

                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    // NUEVO

                    'linea' => $linea,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,

                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,


                    'documentohistorial' => $documentohistorial,
                    'archivospdf' => $archivospdf,
                    'detalleordencompra' => $detalleordencompra,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                    'contrato_anticipo' => $contrato_anticipo,
                    'detalles_contrato' => $detalles_contrato,
                    'pagos_contrato' => $pagos_contrato,
                    'fecha_entrega_c' => $fecha_entrega_c,
                    'peso_entrega_c' => $peso_entrega_c,

                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }

    public function actionAjaxGenerarAsientosGeneral($tipo, $idopcion, $linea, $prefijo, $idordencompra)
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        session()->save();

        // 1. Decodificar el ID contable de acuerdo al contexto del documento
        $idoc = '';
        if ($tipo === 'reparable-form') {
            if ($prefijo === '0') {
                $idoc = $idordencompra;
            } else if (strlen($prefijo) === 7) {
                $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
            } else {
                $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
            }
        } else {
            if (in_array($tipo, ['estiba', 'estiba-dic', 'estiba-moca', 'estiba-comision', 'estiba-contratoa', 'estiba-conint'])) {
                $idoc = $idordencompra;
            } else if ($tipo === 'liquidacion-compra-anticipo') {
                $idop = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
                $ordenpago = $this->con_lista_comprobante_orden_pago_idoc_actual($idop);
                $idoc = $ordenpago->COD_DOCUMENTO_CTBLE;
            } else if (in_array($tipo, ['contrato', 'nota-credito', 'nota-debito', 'pg'])) {
                $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
            } else {
                $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
            }
        }

        // 2. Consultar el fedocumento
        if ($tipo === 'reparable-form') {
            if ($prefijo === '0') {
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
            } else {
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
            }
        } else {
            if (in_array($tipo, ['estiba', 'estiba-dic', 'estiba-moca', 'estiba-comision', 'estiba-contratoa', 'estiba-conint'])) {
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
            } else if ($tipo === 'liquidacion-compra-anticipo') {
                $idop = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $linea)->first();
            } else {
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
            }
        }

        if ($fedocumento && $fedocumento->OPERACION === 'ORDEN_COMPRA_ANTICIPO') {
            return '';
        }

        $anio = $this->anio;
        $empresa = Session::get('empresas')->COD_EMPR;
        $cod_contable = $idoc;
        if ($tipo === 'liquidacion-compra-anticipo' && !empty($fedocumento->ID_DOCUMENTO)) {
            $cod_contable = $fedocumento->ID_DOCUMENTO;
        }
        $ind_anulado = 0;
        $igv = 0;
        $ind_recalcular = 0;
        $centro_costo = '';
        $ind_igv = 0;
        $usuario = Session::get('usuario')->id;

        if ($tipo === 'reparable-form') {
            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');
            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            $empresa_doc_fe = STDEmpresa::where('COD_EMPR', '=', $fedocumento->RUC_PROVEEDOR)->first();
            $tipo_doc_fe = CMPCategoria::where('COD_CATEGORIA', '=', $fedocumento->COD_CATEGORIA_TIPO_DOCUMENTO)->first();

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA ?? date('Y-m-d')));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA ?? date('Y-m-d')));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio_defecto);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio_defecto);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            return View::make('comprobante/asiento/contenedorasientoreparable', [
                'asiento_reparable' => $asiento_reparable,
                'fedocumento' => $fedocumento,
                'combo_moneda_asiento' => $combo_moneda,
                'combo_tipo_documento' => $combo_tipo_documento,
                'combo_tipo_asiento' => $combo_tipo_asiento,
                'linea' => $linea,
                'empresa_doc_fe' => $empresa_doc_fe,
                'tipo_doc_fe' => $tipo_doc_fe,
                'funciones' => $funciones,
                'funcion' => $funciones,
                'array_anio' => $combo_anio_pc,
                'array_periodo' => $combo_periodo,
                'defecto_anio' => $anio_defecto,
                'defecto_periodo' => $periodo_defecto,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'combo_partida' => $combo_partida,
                'combo_tipo_igv' => $combo_tipo_igv,
                'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                'combo_activo' => $combo_activo,
            ]);
        }

        // Comisiones usan SP diferente
        $sp_compras = "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
            @anio = :anio,
            @empresa = :empresa,
            @cod_contable = :cod_contable,
            @ind_anulado = :ind_anulado,
            @igv = :igv,
            @ind_recalcular = :ind_recalcular,
            @centro_costo = :centro_costo,
            @ind_igv = :ind_igv,
            @cod_usuario_registra = :usuario";

        if ($tipo === 'estiba-comision') {
            $sp_compras = "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION]
            @anio = :anio,
            @empresa = :empresa,
            @cod_contable = :cod_contable,
            @ind_anulado = :ind_anulado,
            @igv = :igv,
            @ind_recalcular = :ind_recalcular,
            @centro_costo = :centro_costo,
            @ind_igv = :ind_igv,
            @cod_usuario_registra = :usuario";

            // Sincronizar FE_DETALLE_DOCUMENTO con los totales de FE_DOCUMENTO si hay descuadre previo
            if ($fedocumento && floatval($fedocumento->SUB_TOTAL_VENTA_SOLES) > 0) {
                $detallesExistentes = FeDetalleDocumento::where('ID_DOCUMENTO', $cod_contable)->get();
                if ($detallesExistentes->count() > 0) {
                    $sumDetalle = floatval($detallesExistentes->sum('VAL_SUBTOTAL_SOL'));
                    if (abs(floatval($fedocumento->SUB_TOTAL_VENTA_SOLES) - $sumDetalle) > 0.01) {
                        $lineaComision = $detallesExistentes->first(function ($item) {
                            return stripos($item->PRODUCTO, 'COMISION') !== false;
                        }) ?: $detallesExistentes->first();

                        if ($lineaComision) {
                            $subtotalDoc = floatval($fedocumento->SUB_TOTAL_VENTA_SOLES);
                            $totalDoc = floatval($fedocumento->TOTAL_VENTA_SOLES);
                            FeDetalleDocumento::where('ID_DOCUMENTO', $cod_contable)
                                ->where('LINEID', $lineaComision->LINEID)
                                ->update([
                                    'VAL_SUBTOTAL_SOL' => $subtotalDoc,
                                    'VAL_SUBTOTAL_ORIG' => floatval($fedocumento->SUB_TOTAL_VENTA_ORIG) > 0 ? floatval($fedocumento->SUB_TOTAL_VENTA_ORIG) : $subtotalDoc,
                                    'VAL_VENTA_SOL' => $totalDoc,
                                    'VAL_VENTA_ORIG' => floatval($fedocumento->TOTAL_VENTA_ORIG) > 0 ? floatval($fedocumento->TOTAL_VENTA_ORIG) : $totalDoc,
                                    'PRECIO_UNIT' => $subtotalDoc,
                                    'PRECIO_ORIG' => floatval($fedocumento->SUB_TOTAL_VENTA_ORIG) > 0 ? floatval($fedocumento->SUB_TOTAL_VENTA_ORIG) : $subtotalDoc,
                                ]);
                        }
                    }
                }
            }
        }

        $asiento_compra = $this->ejecutarSP(
            $sp_compras,
            [
                ':anio' => $anio,
                ':empresa' => $empresa,
                ':cod_contable' => $cod_contable,
                ':ind_anulado' => $ind_anulado,
                ':igv' => $igv,
                ':ind_recalcular' => $ind_recalcular,
                ':centro_costo' => $centro_costo,
                ':ind_igv' => $ind_igv,
                ':usuario' => $usuario
            ]
        );

        $respuesta = '';

        if (!empty($asiento_compra)) {
            $respuesta = $asiento_compra[0][0]['RESPUESTA'];
        }

        if (count($asiento_compra) <= 2) {
            array_push($asiento_compra, []);
        }

        if ($tipo === 'estiba-comision' && !empty($asiento_compra) && !empty($asiento_compra[2]) && !empty($asiento_compra[1][0])) {
            $sumDebeMN = 0;
            $sumHaberMN = 0;
            foreach ($asiento_compra[2] as $mov) {
                if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                    $sumDebeMN += floatval($mov['CAN_DEBE_MN'] ?? 0);
                    $sumHaberMN += floatval($mov['CAN_HABER_MN'] ?? 0);
                }
            }

            if (abs($sumDebeMN - $sumHaberMN) > 0.01 && $sumHaberMN > 0) {
                $diff = round($sumHaberMN - $sumDebeMN, 4);
                $tc = floatval($asiento_compra[1][0]['CAN_TIPO_CAMBIO'] ?? 1);
                if ($tc <= 0) $tc = 1;

                $ajustado = false;
                foreach ($asiento_compra[2] as &$mov) {
                    $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                    if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                        $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                        $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                        $ajustado = true;
                        break;
                    }
                }
                unset($mov);

                if (!$ajustado) {
                    foreach ($asiento_compra[2] as &$mov) {
                        if (floatval($mov['CAN_DEBE_MN'] ?? 0) > 0) {
                            $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN']) + $diff, 4);
                            $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                            $ajustado = true;
                            break;
                        }
                    }
                    unset($mov);
                }

                $asiento_compra[1][0]['CAN_TOTAL_DEBE'] = $sumHaberMN;
                $asiento_compra[1][0]['CAN_TOTAL_HABER'] = $sumHaberMN;
                if (floatval($asiento_compra[1][0]['TOTAL_BASE_INAFECTA'] ?? 0) > 0) {
                    $asiento_compra[1][0]['TOTAL_BASE_INAFECTA'] = $sumHaberMN - floatval($asiento_compra[1][0]['TOTAL_IGV'] ?? 0);
                } else if (floatval($asiento_compra[1][0]['TOTAL_BASE_IMPONIBLE'] ?? 0) > 0) {
                    $asiento_compra[1][0]['TOTAL_BASE_IMPONIBLE'] = $sumHaberMN - floatval($asiento_compra[1][0]['TOTAL_IGV'] ?? 0);
                }
            }
        }

        $asiento_reparable_reversion = [[], [], []];
        $asiento_deduccion = [[], [], []];
        $asiento_percepcion = [[], [], []];

        if (!empty($asiento_compra)) {

            $ind_reversion = 'R';

            $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                ->where('COD_ESTADO', 1)
                ->where('TXT_REFERENCIA', $cod_contable)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                ->first();

            if ($asiento_existe_reparable) {
                $asiento_reparable_reversion = $this->ejecutarSP(
                    "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
            @anio = :anio,
            @empresa = :empresa,
            @cod_contable = :cod_contable,
            @ind_anulado = :ind_anulado,
            @ind_recalcular = :ind_recalcular,
            @ind_reversion = :ind_reversion,
            @cod_usuario_registra = :usuario",
                    [
                        ':anio' => $anio,
                        ':empresa' => $empresa,
                        ':cod_contable' => $cod_contable,
                        ':ind_anulado' => $ind_anulado,
                        ':ind_recalcular' => $ind_recalcular,
                        ':ind_reversion' => $ind_reversion,
                        ':usuario' => $usuario
                    ]
                );
            }

            if ($tipo === 'liquidacion-compra-anticipo' && !empty($asiento_compra[1][0])) {
                $monto_anticipo = floatval($fedocumento->TOTAL_VENTA_SOLES ?? ($ordenpago->CAN_TOTAL ?? 0));
                if ($monto_anticipo > 0) {
                    $cab_compra = $asiento_compra[1][0];
                    $tc = floatval($cab_compra['CAN_TIPO_CAMBIO'] ?? 1);
                    if ($tc <= 0) {
                        $tc = 1;
                    }
                    $monto_anticipo_me = round($monto_anticipo / $tc, 4);

                    $cta_284101 = DB::table('WEB.cuentacontables')
                        ->where('empresa_id', $empresa)
                        ->where('anio', $anio)
                        ->where('nro_cuenta', '284101')
                        ->first();
                    $cta_422101 = DB::table('WEB.cuentacontables')
                        ->where('empresa_id', $empresa)
                        ->where('anio', $anio)
                        ->where('nro_cuenta', '422101')
                        ->first();

                    if ($cta_284101 && $cta_422101) {
                        $cab_deduccion = $cab_compra;
                        $cod_asiento_ded = 'ACDED' . substr(str_replace(['ACCO', 'ACCOLQ'], '', $cab_compra['COD_ASIENTO']), -11);
                        $cab_deduccion['COD_ASIENTO'] = $cod_asiento_ded;
                        $cab_deduccion['COD_CATEGORIA_TIPO_ASIENTO'] = 'TAS0000000000007';
                        $cab_deduccion['TXT_CATEGORIA_TIPO_ASIENTO'] = 'DIARIO';
                        $cab_deduccion['TXT_GLOSA'] = preg_replace('/^COMPRAS\s*:\s*/i', 'DIARIO : ', $cab_compra['TXT_GLOSA']);
                        if (strpos($cab_deduccion['TXT_GLOSA'], 'DIARIO :') === false) {
                            $cab_deduccion['TXT_GLOSA'] = 'DIARIO : ' . $cab_compra['TXT_GLOSA'];
                        }
                        $cab_deduccion['CAN_TOTAL_DEBE'] = $monto_anticipo;
                        $cab_deduccion['CAN_TOTAL_HABER'] = $monto_anticipo;
                        $cab_deduccion['COD_ASIENTO_MODELO'] = '1CIX00000646';

                        $det_movimientos = [
                            [
                                'COD_ASIENTO_MOVIMIENTO' => 'ASTMOV1',
                                'COD_EMPR' => $empresa,
                                'COD_CENTRO' => $cab_compra['COD_CENTRO'] ?? '',
                                'COD_ASIENTO' => $cod_asiento_ded,
                                'COD_CUENTA_CONTABLE' => $cta_284101->id,
                                'IND_PRODUCTO' => 0,
                                'TXT_CUENTA_CONTABLE' => $cta_284101->nro_cuenta,
                                'TXT_GLOSA' => $cta_284101->nombre,
                                'CAN_DEBE_MN' => $monto_anticipo,
                                'CAN_HABER_MN' => 0.0000,
                                'CAN_DEBE_ME' => $monto_anticipo_me,
                                'CAN_HABER_ME' => 0.0000,
                                'NRO_LINEA' => 1,
                                'COD_CUO' => '',
                                'IND_EXTORNO' => 0,
                                'TXT_TIPO_REFERENCIA' => '',
                                'TXT_REFERENCIA' => '',
                                'COD_USUARIO_CREA_AUD' => $usuario,
                                'FEC_USUARIO_CREA_AUD' => date('Y-m-d H:i:s'),
                                'COD_USUARIO_MODIF_AUD' => '',
                                'FEC_USUARIO_MODIF_AUD' => date('Y-m-d H:i:s'),
                                'COD_ESTADO' => 1,
                                'COD_DOC_CTBLE_REF' => '',
                                'COD_ORDEN_REF' => '',
                                'COD_PRODUCTO' => '',
                                'TXT_NOMBRE_PRODUCTO' => '',
                                'COD_LOTE' => '',
                                'NRO_LINEA_PRODUCTO' => 0,
                                'COD_EMPR_CLI_REF' => '',
                                'TXT_EMPR_CLI_REF' => '',
                                'DOCUMENTO_REF' => '',
                                'CODIGO_CONTABLE' => '',
                            ],
                            [
                                'COD_ASIENTO_MOVIMIENTO' => 'ASTMOV2',
                                'COD_EMPR' => $empresa,
                                'COD_CENTRO' => $cab_compra['COD_CENTRO'] ?? '',
                                'COD_ASIENTO' => $cod_asiento_ded,
                                'COD_CUENTA_CONTABLE' => $cta_422101->id,
                                'IND_PRODUCTO' => 0,
                                'TXT_CUENTA_CONTABLE' => $cta_422101->nro_cuenta,
                                'TXT_GLOSA' => $cta_422101->nombre,
                                'CAN_DEBE_MN' => 0.0000,
                                'CAN_HABER_MN' => $monto_anticipo,
                                'CAN_DEBE_ME' => 0.0000,
                                'CAN_HABER_ME' => $monto_anticipo_me,
                                'NRO_LINEA' => 2,
                                'COD_CUO' => '',
                                'IND_EXTORNO' => 0,
                                'TXT_TIPO_REFERENCIA' => '',
                                'TXT_REFERENCIA' => '',
                                'COD_USUARIO_CREA_AUD' => $usuario,
                                'FEC_USUARIO_CREA_AUD' => date('Y-m-d H:i:s'),
                                'COD_USUARIO_MODIF_AUD' => '',
                                'FEC_USUARIO_MODIF_AUD' => date('Y-m-d H:i:s'),
                                'COD_ESTADO' => 1,
                                'COD_DOC_CTBLE_REF' => '',
                                'COD_ORDEN_REF' => '',
                                'COD_PRODUCTO' => '',
                                'TXT_NOMBRE_PRODUCTO' => '',
                                'COD_LOTE' => '',
                                'NRO_LINEA_PRODUCTO' => 0,
                                'COD_EMPR_CLI_REF' => '',
                                'TXT_EMPR_CLI_REF' => '',
                                'DOCUMENTO_REF' => '',
                                'CODIGO_CONTABLE' => '',
                            ]
                        ];

                        $asiento_deduccion = [
                            [['RESPUESTA' => 'ASIENTO CORRECTO']],
                            [$cab_deduccion],
                            $det_movimientos
                        ];
                    }
                }
            }

            if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                $asiento_deduccion = $this->ejecutarSP(
                    "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
            @anio = :anio,
            @empresa = :empresa,
            @cod_contable = :cod_contable,
            @ind_anulado = :ind_anulado,
            @igv = :igv,
            @ind_recalcular = :ind_recalcular,
            @centro_costo = :centro_costo,
            @ind_igv = :ind_igv,
            @cod_usuario_registra = :usuario",
                    [
                        ':anio' => $anio,
                        ':empresa' => $empresa,
                        ':cod_contable' => $cod_contable,
                        ':ind_anulado' => $ind_anulado,
                        ':igv' => $igv,
                        ':ind_recalcular' => $ind_recalcular,
                        ':centro_costo' => $centro_costo,
                        ':ind_igv' => $ind_igv,
                        ':usuario' => $usuario
                    ]
                );
            }

            if ($fedocumento->PERCEPCION > 0.0000) {
                $asiento_percepcion = $this->ejecutarSP(
                    "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
            @anio = :anio,
            @empresa = :empresa,
            @cod_contable = :cod_contable,
            @ind_anulado = :ind_anulado,
            @ind_recalcular = :ind_recalcular,
            @cod_usuario_registra = :usuario",
                    [
                        ':anio' => $anio,
                        ':empresa' => $empresa,
                        ':cod_contable' => $cod_contable,
                        ':ind_anulado' => $ind_anulado,
                        ':ind_recalcular' => $ind_recalcular,
                        ':usuario' => $usuario
                    ]
                );
            }
        }

        $ind_reversion = 'N';

        // Optimización: El asiento reparable se genera bajo demanda exclusivamente en su propio endpoint (tipo 'reparable-form')
        // y no se renderiza en la vista principal de compras/estiba/contratos, ahorrando 1.0 a 1.3s de ejecución redundante.
        $asiento_reparable = [[], [], []];

        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
        $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');
        $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
        $funciones = $this;

        $empresa_doc_fe = STDEmpresa::where('COD_EMPR', '=', $fedocumento->RUC_PROVEEDOR)->first();
        $tipo_doc_fe = CMPCategoria::where('COD_CATEGORIA', '=', $fedocumento->COD_CATEGORIA_TIPO_DOCUMENTO)->first();

        $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA ?? date('Y-m-d')));
        $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA ?? date('Y-m-d')));

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
        $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio_defecto);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio_defecto);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

        $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

        $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

        return View::make('comprobante/asiento/contenedorasiento_partial', [
            'asiento_compra' => $asiento_compra,
            'asiento_reparable_reversion' => $asiento_reparable_reversion,
            'asiento_deduccion' => $asiento_deduccion,
            'asiento_percepcion' => $asiento_percepcion,
            'asiento_reparable' => $asiento_reparable,
            'fedocumento' => $fedocumento,
            'combo_moneda_asiento' => $combo_moneda,
            'combo_tipo_documento' => $combo_tipo_documento,
            'combo_descuento' => $combo_descuento,
            'combo_tipo_asiento' => $combo_tipo_asiento,
            'linea' => $linea,
            'empresa_doc_fe' => $empresa_doc_fe,
            'tipo_doc_fe' => $tipo_doc_fe,
            'funciones' => $funciones,
            'funcion' => $funciones,
            'array_anio' => $combo_anio_pc,
            'array_periodo' => $combo_periodo,
            'defecto_anio' => $anio_defecto,
            'defecto_periodo' => $periodo_defecto,
            'combo_nivel_pc' => $combo_nivel_pc,
            'combo_cuenta' => $combo_cuenta,
            'combo_partida' => $combo_partida,
            'combo_tipo_igv' => $combo_tipo_igv,
            'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
            'combo_activo' => $combo_activo,
        ]);
    }

    public function actionAgregarObservacionContabilidadLiquidacionCompraAnticipo($idopcion, $linea, $prefijo, $idordenpago, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idop = $this->funciones->decodificarmaestraprefijo($idordenpago, $prefijo);
        $ordenpago = $this->con_lista_comprobante_orden_pago_idoc_actual($idop);

        $idoc = $ordenpago->COD_DOCUMENTO_CTBLE;

        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idoc);

        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $linea)->where('TXT_PROCEDENCIA', '<>', 'SUE')->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idop)->where('DOCUMENTO_ITEM', '=', $linea)->where('TXT_PROCEDENCIA', '<>', 'SUE')->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivoob'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede observar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-administracion-liquidacion-compra-anticipo/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordenpago)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }

                foreach ($archivoob as $index => $item) {


                    $docu_asoci = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idop)->where('COD_ESTADO', '=', 1)
                        ->where('COD_CATEGORIA_DOCUMENTO', '=', $item)->first();
                    if (count($docu_asoci) > 0) {

                        Archivo::where('ID_DOCUMENTO', '=', $idop)
                            ->where('ACTIVO', '=', '1')
                            ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                            ->where('TIPO_ARCHIVO', '=', $item)
                            ->update(
                                [
                                    'ACTIVO' => 0,
                                    'FECHA_MOD' => $this->fechaactual,
                                    'USUARIO_MOD' => Session::get('usuario')->id
                                ]
                            );

                    } else {

                        $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                        $docasociar = new CMPDocAsociarCompra;
                        $docasociar->COD_ORDEN = $idop;
                        $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                        $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                        $docasociar->IND_OBLIGATORIO = 0;
                        $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                        $docasociar->TXT_ASIGNADO = $categoria->TXT_ABREVIATURA;
                        $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                        $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $docasociar->COD_ESTADO = 1;
                        $docasociar->TIP_DOC = $categoria->CODIGO_SUNAT;
                        $docasociar->save();

                    }

                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();


                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD');
                //geolocalización

                FeDocumento::where('ID_DOCUMENTO', $idop)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ind_observacion' => 1,
                            'TXT_OBSERVADO' => 'OBSERVADO',
                            'area_observacion' => 'CONT'
                        ]
                    );


                DB::commit();

                Session::flash('operacion_id', 'LIQUIDACION_COMPRA_ANTICIPO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $idop . ' OBSERVADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();

                Session::flash('operacion_id', 'LIQUIDACION_COMPRA_ANTICIPO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();

            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            //$archivospdf            =   $this->lista_archivos_total_pdf($idoc,$fedocumento->DOCUMENTO_ITEM);


            $codigo_sunat = 'N';
            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();


            return View::make('comprobante/observaradministracioncontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }


    public function actionListarAprobarUsuarioContacto($idopcion, Request $request)
    {

        if ($_POST) {
            $msjarray = array();
            $respuesta = json_decode($request['pedido'], true);
            $conts = 0;
            $contw = 0;
            $contd = 0;

            //dd("hola");
            foreach ($respuesta as $obj) {

                $pedido_id = $obj['id'];
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                if ($fedocumento->COD_ESTADO == 'ETM0000000000003') {

                    FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                        ->update(
                            [
                                'COD_ESTADO' => 'ETM0000000000005',
                                'TXT_ESTADO' => 'APROBADOO',
                                'ind_email_adm' => 0,
                                'fecha_pr' => $this->fechaactual,
                                'usuario_pr' => Session::get('usuario')->id
                            ]
                        );

                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                    $documento->MENSAJE = '';
                    $documento->save();

                    //geolocalizacion
                    $device_info = $request['device_info'];
                    $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                    //geolocalización


                    //whatsaap para administracion
                    $fedocumento_w = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                    $ordencompra = CMPOrden::where('COD_ORDEN', '=', $pedido_id)->first();

                    $empresa = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR)->first();
                    $mensaje = 'COMPROBANTE : ' . $fedocumento_w->ID_DOCUMENTO
                        . '%0D%0A' . 'EMPRESA : ' . $empresa->NOM_EMPR . '%0D%0A'
                        . 'PROVEEDOR : ' . $ordencompra->TXT_EMPR_CLIENTE . '%0D%0A'
                        . 'ESTADO : ' . $fedocumento_w->TXT_ESTADO . '%0D%0A';


                    $msjarray[] = array("data_0" => $fedocumento->ID_DOCUMENTO,
                        "data_1" => 'COMPROBANTE APROBADO POR CONTABILIDAD',
                        "tipo" => 'S');
                    $conts = $conts + 1;
                    $codigo = $fedocumento->ID_DOCUMENTO;

                } else {
                    /**** ERROR DE PROGRMACION O SINTAXIS ****/
                    $msjarray[] = array("data_0" => $fedocumento->ID_DOCUMENTO,
                        "data_1" => 'ESTE COMPROBANTE YA ESTA APROBADO POR CONTABILIDAD',
                        "tipo" => 'D');
                    $contd = $contd + 1;

                }

            }


            /************** MENSAJES DEL DETALLE PEDIDO  ******************/
            $msjarray[] = array("data_0" => $conts,
                "data_1" => 'COMPROBANTE APROBADO POR CONTABILIDAD',
                "tipo" => 'TS');

            $msjarray[] = array("data_0" => $contw,
                "data_1" => 'COMPROBANTE APROBADO POR CONTABILIDAD',
                "tipo" => 'TW');

            $msjarray[] = array("data_0" => $contd,
                "data_1" => 'COMPROBANTES ERRADOS',
                "tipo" => 'TD');

            $msjjson = json_encode($msjarray);


            return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('xmlmsj', $msjjson);


        }
    }


    public function actionExtornarAprobar($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Extornar  Comprobante');


        if ($_POST) {
            $descripcion = $request['descripcion'];

            FeDocumento::where('ID_DOCUMENTO', $idoc)->where('COD_ESTADO', '<>', 'ETM0000000000006')
                ->update(
                    [
                        'COD_ESTADO' => 'ETM0000000000006',
                        'TXT_ESTADO' => 'RECHAZADO',
                        'ind_email_ba' => 0,
                        'mensaje_exuc' => $descripcion,
                        'mensaje_exap' => '',
                        'mensaje_exadm' => '',
                        'fecha_ex' => $this->fechaactual,
                        'usuario_ex' => Session::get('usuario')->id
                    ]
                );


            $ordencompra_t = CMPOrden::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->first();
            //HISTORIAL DE DOCUMENTO APROBADO
            $documento = new FeDocumentoHistorial;
            $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
            $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
            $documento->FECHA = $this->fechaactual;
            $documento->USUARIO_ID = Session::get('usuario')->id;
            $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
            $documento->TIPO = 'RECHAZADO POR CONTABILIDAD';
            $documento->MENSAJE = '';
            $documento->save();

            //geolocalizacion
            $device_info = $request['device_info'];
            $this->con_datos_de_la_pc($device_info, $fedocumento, 'RECHAZADO POR CONTABILIDAD');
            //geolocalización


            return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobantes Lote: ' . $ordencompra->COD_ORDEN . ' EXTORNADA con EXITO');

        } else {


            return View::make('comprobante/extornarcontabilidad',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'idopcion' => $idopcion,
                    'linea' => $linea,

                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionObtenerPeriodoTipoCambio(Request $request)
    {
        $fecha = $request->input('fecha');

        $dt = new DateTime($fecha);

        $tipoCambio = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', $dt->format('Y-m-d'))
            ->where('COD_ESTADO', '=', 1)
            ->first();

        $periodo = CONPeriodo::where('COD_ANIO', '=', $dt->format("Y"))
            ->where('COD_MES', '=', $dt->format("m"))
            ->where('COD_EMPR', '=', Session::get('empresas')->COD_EMPR)
            ->where('COD_ESTADO', '=', 1)
            ->first();

        $codPeriodo = '';
        $codAnio = '';
        $tipoCambioVenta = 0.0000;

        if (isset($periodo)) {
            $codPeriodo = $periodo->COD_PERIODO;
            $codAnio = $periodo->COD_ANIO;
        }

        if (isset($tipoCambio)) {
            $tipoCambioVenta = $tipoCambio->CAN_VENTA;
        }

        return response()->json([
            'status' => 'success',
            'tipoCambio' => $tipoCambioVenta,
            'periodo' => $codPeriodo,
            'anio' => $codAnio,
            'mensajeTc' => $tipoCambioVenta <= 0 ? 'Aún no se ha registrado el tipo de cambio del día para la fecha seleccionada.' : '',
        ]);

    }

    public function actionAprobarContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/


        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $detalleordencompraaf = $this->con_lista_detalle_comprobante_idoc_actual_af($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();

                $fedocumento_ap = FeDocumento::from(DB::raw('FE_DOCUMENTO WITH (UPDLOCK, HOLDLOCK)'))
                    ->where('ID_DOCUMENTO', '=', $idoc)
                    ->where('DOCUMENTO_ITEM', '=', $linea)
                    ->where('COD_ESTADO', '<>', 'ETM0000000000003')
                    ->first();
                if ($fedocumento_ap) {
                    DB::rollBack();
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();

                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];

                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                    //LE LLEGA AL USUARIO DE CONTACTO
                    $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
                    $empresa = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR)->first();
                    $mensaje = 'COMPROBANTE: ' . $fedocumento->ID_DOCUMENTO
                        . '%0D%0A' . 'EMPRESA : ' . $empresa->NOM_EMPR . '%0D%0A'
                        . 'PROVEEDOR : ' . $ordencompra->TXT_EMPR_CLIENTE . '%0D%0A'
                        . 'ESTADO : ' . $fedocumento->TXT_ESTADO . '%0D%0A'
                        . 'RECOMENDACION : ' . $descripcion . '%0D%0A';
                }

                $filespdf = $request['otros'];

                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $ordencompra->COD_ORDEN . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $ordencompra->NRO_DOCUMENTO_CLIENTE;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $ordencompra->COD_ORDEN;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }

                $nro_cuenta_contable = $request['nro_cuenta_contable'];

                FeDocumento::where('ID_DOCUMENTO', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,
                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                //whatsaap para administracion
                $fedocumento_w = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $ordencompra = CMPOrden::where('COD_ORDEN', '=', $pedido_id)->first();

                $empresa = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR)->first();
                $mensaje = 'COMPROBANTE : ' . $fedocumento_w->ID_DOCUMENTO
                    . '%0D%0A' . 'EMPRESA : ' . $empresa->NOM_EMPR . '%0D%0A'
                    . 'PROVEEDOR : ' . $ordencompra->TXT_EMPR_CLIENTE . '%0D%0A'
                    . 'ESTADO : ' . $fedocumento_w->TXT_ESTADO . '%0D%0A';


                $orden = CMPOrden::where('COD_ORDEN', '=', $pedido_id)->first();
                $conexionbd = 'sqlsrv';
                if ($orden->COD_CENTRO == 'CEN0000000000004') { //rioja
                    $conexionbd = 'sqlsrv_r';
                } else {
                    if ($orden->COD_CENTRO == 'CEN0000000000006') { //bellavista
                        $conexionbd = 'sqlsrv_b';
                    }
                }

                DB::connection($conexionbd)->table('CMP.ORDEN')
                    ->where('COD_ORDEN', $orden->COD_ORDEN)
                    ->update(['COD_OPERACION' => 1, 'FEC_USUARIO_MODIF_AUD' => $this->hoy]);


                //enviar tablas de fe_documento y fe_detalledocuemto
                if ($orden->COD_CENTRO == 'CEN0000000000004' || $orden->COD_CENTRO == 'CEN0000000000006') { //rioja
                    //dd($conexionbd);
                    //FE_DOCUENTO
                    $referenciaAsocQuery = FeDocumento::select('ID_DOCUMENTO'
                        , 'DOCUMENTO_ITEM'
                        , 'RUC_PROVEEDOR'
                        , 'RZ_PROVEEDOR'
                        , 'TIPO_CLIENTE'
                        , 'ID_CLIENTE'
                        , 'NOMBRE_CLIENTE'
                        , 'DIRECCION_CLIENTE'
                        , 'NUM_DOC_VENTA'
                        , 'SERIE'
                        , 'NUMERO'
                        , 'ID_TIPO_DOC'
                        , 'FEC_VENTA'
                        , 'FEC_VENCI_PAGO'
                        , 'FORMA_PAGO'
                        , 'FORMA_PAGO_DIAS'
                        , 'MONEDA'
                        , 'VALOR_TIPO_CAMBIO'
                        , 'VALOR_IGV_ORIG'
                        , 'VALOR_IGV_SOLES'
                        , 'SUB_TOTAL_VENTA_ORIG'
                        , 'SUB_TOTAL_VENTA_SOLES'
                        , 'TOTAL_VENTA_ORIG'
                        , 'TOTAL_VENTA_SOLES'
                        , 'V_EXONERADO'
                        , 'ESTADO'
                        , 'NUM_DOC_ELECT'
                        , 'ES_TRANS_GRATUITA'
                        , 'DES_COM'
                        , 'ES_ANULADO'
                        , 'ENVIADO_EMAIL'
                        , 'ENVIADO_EXTERNO'
                        , 'NRO_ORDEN_COMP'
                        , 'NUM_GUIA'
                        , 'TIPO_DOC_REL'
                        , 'CON_DETRACCION'
                        , 'OBSERVACION'
                        , 'HORA_EMISION'
                        , 'ES_TURISTICO'
                        , 'ES_EXONERADO'
                        , 'GUIA_CLIENTE'
                        , 'GLOSA_DETALE'
                        , 'VALIDACION_SUNAT'
                        , 'ID_MOTIVO_EMISION'
                        , 'MOTIVO_EMISION'
                        , 'MONTO_IMP_BOLSA'
                        , 'MONTO_DETRACCION'
                        , 'MONTO_RETENCION'
                        , 'MONTO_NETO_PAGO'
                        , 'DESCUENTO_I'
                        , 'DESCUENTO'
                        , 'IMPUESTO_2'
                        , 'TIPO_DETRACCION'
                        , 'PORC_DETRACCION'
                        , 'MONTO_ANTICIPO'
                        , 'COD_ESTADO'
                        , 'TXT_ESTADO'
                        , 'COD_EMPR'
                        , 'TXT_EMPR'
                        , 'COD_CONTACTO'
                        , 'TXT_CONTACTO'
                        , 'TXT_PROCEDENCIA'
                        , 'ARCHIVO_XML'
                        , 'ARCHIVO_CDR'
                        , 'ARCHIVO_PDF'
                        , 'success'
                        , 'message'
                        , 'estadoCp'
                        , 'nestadoCp'
                        , 'estadoRuc'
                        , 'nestadoRuc'
                        , 'condDomiRuc'
                        , 'ncondDomiRuc'
                        , 'CODIGO_CDR'
                        , 'RESPUESTA_CDR'
                        , 'ind_ruc'
                        , 'ind_rz'
                        , 'ind_moneda'
                        , 'ind_total'
                        , 'ind_cantidaditem'
                        , 'ind_formapago'
                        , 'ind_errototal'
                        , 'dni_usuariocontacto'
                        , 'usuario_pa'
                        , 'usuario_uc'
                        , 'usuario_ap'
                        , 'usuario_pr'
                        , 'usuario_ex'
                        , 'mensaje_exuc'
                        , 'mensaje_exap'
                        , 'mensaje_exadm'
                        , 'ind_email_uc'
                        , 'ind_email_ap'
                        , 'ind_email_adm'
                        , 'ind_email_clap'
                        , 'ind_email_ba'
                        , 'ind_observacion'
                        , 'area_observacion'
                        , 'OPERACION'
                        , 'PERCEPCION'
                        , 'usuario_tes'
                        , 'LOTE'
                        , 'TXT_REFERENCIA')
                        ->where('ID_DOCUMENTO', '=', $orden->COD_ORDEN)
                        ->get();


                    //dd($referenciaAsocQuery);
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsert = $referenciaAsocQuery->toArray();
                    //dd($dataToInsert);

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DOCUMENTO')->insert($dataToInsert);

                    //FE_DETALLE_DOCUENTO
                    $referenciaAsocQueryd = FeDetalleDocumento::select('*')
                        ->where('ID_DOCUMENTO', '=', $orden->COD_ORDEN)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertd = $referenciaAsocQueryd->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DETALLE_DOCUMENTO')->insert($dataToInsertd);


                    //FE_FORMAPAGO
                    $referenciaAsocQueryfp = FeFormaPago::select('ID_DOCUMENTO', 'DOCUMENTO_ITEM', 'ID_CUOTA', 'ID_MONEDA', 'MONTO_CUOTA', 'FECHA_PAGO')
                        ->where('ID_DOCUMENTO', '=', $orden->COD_ORDEN)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    //$dataToInsertfp = $referenciaAsocQueryfp->toArray();


                    $dataToInsertfp = $referenciaAsocQueryfp->map(function ($item) {
                        if ($item['FECHA_PAGO']) {
                            $item['FECHA_PAGO'] = date('Ymd', strtotime($item['FECHA_PAGO']));
                        }
                        return $item;
                    })->toArray();

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_FORMAPAGO')->insert($dataToInsertfp);

                }


                DB::commit();
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
            $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
            $detalleordencompraaf = $this->con_lista_detalle_comprobante_idoc_actual_af($idoc);

            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            if ($fedocumento->nestadoCp === null) {

                //dd("hola");
                $rh = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)
                    ->where('COD_ESTADO', '=', 1)
                    ->whereIn('COD_CATEGORIA_DOCUMENTO', ['DCC0000000000013'])
                    ->get();
                $fechaemision = date_format(date_create($fedocumento->FEC_VENTA), 'd/m/Y');

                $token = '';
                if ($prefijocarperta == 'II') {
                    $token = $this->generartoken_ii();
                } else {
                    $token = $this->generartoken_is();
                }


                //$numero              =      $fedocumento->NUMERO;
                $numero = ltrim($fedocumento->NUMERO, '0');

                //dd($numero);

                if (count($rh) <= 0) {
                    //FACTURA
                    $rvalidar = $this->validar_xml($token,
                        $fedocumento->ID_CLIENTE,
                        $fedocumento->RUC_PROVEEDOR,
                        $fedocumento->ID_TIPO_DOC,
                        $fedocumento->SERIE,
                        $numero,
                        $fechaemision,
                        $fedocumento->TOTAL_VENTA_ORIG);
                } else {
                    //RECIBO POR HONORARIO
                    $rvalidar = $this->validar_xml($token,
                        $fedocumento->ID_CLIENTE,
                        $fedocumento->RUC_PROVEEDOR,
                        $fedocumento->ID_TIPO_DOC,
                        $fedocumento->SERIE,
                        $numero,
                        $fechaemision,
                        $fedocumento->TOTAL_VENTA_ORIG + $fedocumento->MONTO_RETENCION);
                }

                $arvalidar = json_decode($rvalidar, true);
                if (isset($arvalidar['success'])) {

                    if ($arvalidar['success']) {

                        $datares = $arvalidar['data'];
                        if (!isset($datares['estadoCp'])) {
                            return Redirect::back()->with('errorurl', 'Hay fallas en sunat para consultar el XML');
                        }

                        $estadoCp = $datares['estadoCp'];


                        $tablaestacp = Estado::where('tipo', '=', 'estadoCp')->where('codigo', '=', $estadoCp)->first();
                        //dd($tablaestacp);
                        $estadoRuc = '';
                        $txtestadoRuc = '';
                        $estadoDomiRuc = '';
                        $txtestadoDomiRuc = '';

                        if (isset($datares['estadoRuc'])) {
                            $tablaestaruc = Estado::where('tipo', '=', 'estadoRuc')->where('codigo', '=', $datares['estadoRuc'])->first();
                            $estadoRuc = $tablaestaruc->codigo;
                            $txtestadoRuc = $tablaestaruc->nombre;
                        }
                        if (isset($datares['condDomiRuc'])) {
                            $tablaestaDomiRuc = Estado::where('tipo', '=', 'condDomiRuc')->where('codigo', '=', $datares['condDomiRuc'])->first();
                            $estadoDomiRuc = $tablaestaDomiRuc->codigo;
                            $txtestadoDomiRuc = $tablaestaDomiRuc->nombre;
                        }


                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message'],
                                    'estadoCp' => $tablaestacp->codigo,
                                    'nestadoCp' => $tablaestacp->nombre,
                                    'estadoRuc' => $estadoRuc,
                                    'nestadoRuc' => $txtestadoRuc,
                                    'condDomiRuc' => $estadoDomiRuc,
                                    'ncondDomiRuc' => $txtestadoDomiRuc,
                                ]);

                        if ($tablaestacp->codigo == '0' && $fedocumento->ID_TIPO_DOC == 'R1') {

                            FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)
                                ->update(
                                    [
                                        'success' => $arvalidar['success'],
                                        'message' => $arvalidar['message'],
                                        'estadoCp' => '1',
                                        'nestadoCp' => 'ACEPTADO',
                                        'estadoRuc' => '00',
                                        'nestadoRuc' => 'ACTIVO',
                                        'condDomiRuc' => '00',
                                        'ncondDomiRuc' => 'HABIDO',
                                    ]);

                        }


                    } else {
                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message']
                                ]);
                    }
                }


            }


            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();
            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();

            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);

            //orden de ingreso
            $orden_f = CMPOrden::where('COD_ORDEN', '=', $idoc)->first();
            $conexionbd = 'sqlsrv';
            if ($orden_f->COD_CENTRO == 'CEN0000000000004') { //rioja
                $conexionbd = 'sqlsrv_r';
            } else {
                if ($orden_f->COD_CENTRO == 'CEN0000000000006') { //bellavista
                    $conexionbd = 'sqlsrv_b';
                }
            }
            $referencia = DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA', '=', $ordencompra->COD_ORDEN)
                ->where('COD_TABLA_ASOC', 'like', '%OI%')
                ->orderBy('COD_TABLA_ASOC', 'desc')
                ->first();
            $ordeningreso = array();
            if (count($referencia) > 0) {
                $ordeningreso = DB::connection($conexionbd)->table('CMP.ORDEN')->where('COD_ORDEN', '=', $referencia->COD_TABLA_ASOC)->first();
            }
            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();


            $ordencompra_t = CMPOrden::where('COD_ORDEN', '=', $idoc)->first();
            $codigo_sunat = 'I';
            if ($ordencompra_t->IND_VARIAS_ENTREGAS == 0) {
                $codigo_sunat = 'N';
            }
            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->where('TXT_GLOSA', '=', 'O')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();


            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');
            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
            $ordencompra_f = CMPOrden::where('COD_ORDEN', '=', $idoc)->first();

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            //$combo_empresa = $this->gn_combo_empresa_xcliprov('Seleccione Proveedor', '', 'P');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);
            $ind_reversion = 'N';
            $asiento_reparable = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':ind_recalcular' => $ind_recalcular,
                    ':ind_reversion' => $ind_reversion,
                    ':usuario' => $usuario
                ]
            );



            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;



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


            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }




            return View::make('comprobante/aprobarcon',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'ordeningreso' => $ordeningreso,
                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'ordencompra_f' => $ordencompra_f,
                    'lista_anticipo_merge' => $lista_anticipo_merge,
                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,

                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,

                    //'combo_empresa_proveedor' => $combo_empresa,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    // NUEVO
                    'totalarchivos' => $totalarchivos,
                    'ordencompra_t' => $ordencompra_t,
                    'linea' => $linea,
                    'detalleordencompra' => $detalleordencompra,
                    'detalleordencompraaf' => $detalleordencompraaf,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,

                    'archivospdf' => $archivospdf,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }


    public function actionRefrescarSunatOc($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $prefijocarperta        =   $this->prefijo_empresa($fedocumento->COD_EMPR);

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

                FeDocumento::where('ID_DOCUMENTO','=',$fedocumento->ID_DOCUMENTO)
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
        return back()->with('bienhecho', 'Se actualizo Informacion');
    }

    public function actionRefrescarSunatContrato($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $prefijocarperta        =   $this->prefijo_empresa($fedocumento->COD_EMPR);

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

                FeDocumento::where('ID_DOCUMENTO','=',$fedocumento->ID_DOCUMENTO)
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
        return back()->with('bienhecho', 'Se actualizo Informacion');
    }


    public function actionRefrescarSunatComision($idopcion, $linea, $idordencompra, Request $request)
    {
        $idoc = $idordencompra;
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $prefijocarperta        =   $this->prefijo_empresa($fedocumento->COD_EMPR);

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

                FeDocumento::where('ID_DOCUMENTO','=',$fedocumento->ID_DOCUMENTO)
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
        return Redirect::to('aprobar-comprobante-contabilidad-estiba-comision/' . $idopcion . '/' . $idordencompra)->with('bienhecho', 'Se actualizo Informacion');
    }

    public function actionExtornarObsNotaCredito($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $prefijocarperta        =   $this->prefijo_empresa($fedocumento->COD_EMPR);


        //dd($idoc);
        FeDocumento::where('ID_DOCUMENTO', $idoc)
            ->update(
                [
                    'ind_observacion' => '0'
                ]
            );

        CMPDocAsociarCompra::where('COD_ORDEN', $idoc)
        ->where('TIP_DOC', 'O')
        ->where('COD_ESTADO', 1)
        ->update(
            [
                'COD_ESTADO' => '0'
            ]
        );

        Archivo::where('ID_DOCUMENTO', $idoc)
            ->update(
                [
                    'ACTIVO' => '1'
                ]
            );

        $documento                              =   new FeDocumentoHistorial;
        $documento->ID_DOCUMENTO                =   $idoc;
        $documento->DOCUMENTO_ITEM              =   $linea;
        $documento->FECHA                       =   $this->fechaactual;
        $documento->USUARIO_ID                  =   Session::get('usuario')->id;
        $documento->USUARIO_NOMBRE              =   Session::get('usuario')->nombre;
        $documento->TIPO                        =   'SE EXTORNO LA ULTIMA OBSERVACION';
        $documento->MENSAJE                     =   '';
        $documento->save();

        return Redirect::to('aprobar-comprobante-contabilidad-nota-credito/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('bienhecho', 'Se extorno la ultima observacion');
    }

    public function actionExtornarObsOc($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $prefijocarperta        =   $this->prefijo_empresa($fedocumento->COD_EMPR);

        FeDocumento::where('ID_DOCUMENTO', $idoc)
            ->update(
                [
                    'ind_observacion' => '0'
                ]
            );

        CMPDocAsociarCompra::where('COD_ORDEN', $idoc)
        ->where('TIP_DOC', 'O')
        ->where('COD_ESTADO', 1)
        ->update(
            [
                'COD_ESTADO' => '0'
            ]
        );

        Archivo::where('ID_DOCUMENTO', $idoc)
            ->update(
                [
                    'ACTIVO' => '1'
                ]
            );

        $documento                              =   new FeDocumentoHistorial;
        $documento->ID_DOCUMENTO                =   $idoc;
        $documento->DOCUMENTO_ITEM              =   $linea;
        $documento->FECHA                       =   $this->fechaactual;
        $documento->USUARIO_ID                  =   Session::get('usuario')->id;
        $documento->USUARIO_NOMBRE              =   Session::get('usuario')->nombre;
        $documento->TIPO                        =   'SE EXTORNO LA ULTIMA OBSERVACION';
        $documento->MENSAJE                     =   '';
        $documento->save();

        return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('bienhecho', 'Se extorno la ultima observacion');
    }

    public function actionExtornarObsContrato($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $fedocumento            =   FeDocumento::where('ID_DOCUMENTO','=',$idoc)->where('DOCUMENTO_ITEM','=',$linea)->first();
        $prefijocarperta        =   $this->prefijo_empresa($fedocumento->COD_EMPR);

        FeDocumento::where('ID_DOCUMENTO', $idoc)
            ->update(
                [
                    'ind_observacion' => '0'
                ]
            );

        CMPDocAsociarCompra::where('COD_ORDEN', $idoc)
        ->where('TIP_DOC', 'O')
        ->where('COD_ESTADO', 1)
        ->update(
            [
                'COD_ESTADO' => '0'
            ]
        );

        Archivo::where('ID_DOCUMENTO', $idoc)
            ->update(
                [
                    'ACTIVO' => '1'
                ]
            );

        $documento                              =   new FeDocumentoHistorial;
        $documento->ID_DOCUMENTO                =   $idoc;
        $documento->DOCUMENTO_ITEM              =   $linea;
        $documento->FECHA                       =   $this->fechaactual;
        $documento->USUARIO_ID                  =   Session::get('usuario')->id;
        $documento->USUARIO_NOMBRE              =   Session::get('usuario')->nombre;
        $documento->TIPO                        =   'SE EXTORNO LA ULTIMA OBSERVACION';
        $documento->MENSAJE                     =   '';
        $documento->save();

        return Redirect::to('aprobar-comprobante-contabilidad-contrato/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('bienhecho', 'Se extorno la ultima observacion');
    }

    public function actionAprobarContabilidadReparable($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/


        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar Comprobante Reparable');

        if ($_POST) {
            try {

                DB::beginTransaction();

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                FeDocumento::where('ID_DOCUMENTO', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'IND_REPARABLE' => '0'
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO DOCUMENTO REPARABLE';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO DOCUMENTO REPARABLE');
                //geolocalización


                //VERIFICAR SI ES HIBRIDO
                $tarchivoshibrido = CMPDocAsociarCompra::where('COD_ORDEN', '=', $pedido_id)
                    ->whereIn('TXT_ASIGNADO', ['ARCHIVO_VIRTUAL'])
                    ->where('TIP_DOC', '=', 'F')
                    ->get();


                foreach ($tarchivoshibrido as $index => $item) {

                    CMPDocAsociarCompra::where('COD_ORDEN', $pedido_id)->where('COD_CATEGORIA_DOCUMENTO', '=', $item->COD_CATEGORIA_DOCUMENTO)
                        ->where('TIP_DOC', '=', 'F')
                        ->update(
                            [
                                'TXT_ASIGNADO' => 'ARCHIVO_FISICO'
                            ]
                        );
                    FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                        ->update(
                            [
                                'IND_REPARABLE' => '1',
                                'MODO_REPARABLE' => 'ARCHIVO_FISICO'
                            ]
                        );
                }


                DB::commit();
                return Redirect::to('/gestion-de-comprobantes-reparable/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                return Redirect::to('gestion-de-comprobantes-reparable/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }

        }

    }


    public function actionAprobarContabilidadEstibaDIC($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                }

                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        $larchivos = Archivo::get();
                        $nombre = $idoc . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $idoc;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = count($larchivos) . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $idoc;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }

                $nro_cuenta_contable = $request['nro_cuenta_contable'];
                FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADO',
                            'IND_CONTABILIDAD_APRO' => '1',
                            'NRO_CUENTA' => $nro_cuenta_contable,
                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                DB::commit();
                Session::flash('operacion_id', 'DOCUMENTO_INTERNO_COMPRA');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $pedido_id . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'DOCUMENTO_INTERNO_COMPRA');
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {


            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);

            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';


            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_GLOSA', '=', 'O')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');
            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();

            $lotes = FeRefAsoc::where('lote', '=', $idoc)
                ->pluck('ID_DOCUMENTO')
                ->toArray();
            $documento_asociados = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
            $documento_top = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();

            $linea = $fedocumento->DOCUMENTO_ITEM;

            $fereftop1 = FeRefAsoc::where('lote', '=', $idoc)->first();

            $lotes = FeRefAsoc::where('lote', '=', $idoc)
                ->pluck('ID_DOCUMENTO')
                ->toArray();
            $documento_asociados = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
            $documento_top = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);


            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);
            $ind_reversion = 'N';
            $asiento_reparable = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':ind_recalcular' => $ind_recalcular,
                    ':ind_reversion' => $ind_reversion,
                    ':usuario' => $usuario
                ]
            );


            

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconestibadic',
                [
                    'fedocumento' => $fedocumento,
                    'detalleordencompra' => $detalleordencompra,
                    'documento_asociados' => $documento_asociados,
                    'documento_top' => $documento_top,
                    'fereftop1' => $fereftop1,
                    'documento_asociados' => $documento_asociados,
                    'documento_top' => $documento_top,

                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,

                    //'combo_empresa_proveedor' => $combo_empresa,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    // NUEVO

                    'lote' => $lote,
                    'archivospdf' => $archivospdf,
                    'trabajador' => $trabajador,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,
                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    //'tp'                    =>  $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,

                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }


    public function actionAprobarContabilidadEstibaOca($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $lote = $lote;
        $lotes = FeRefAsoc::where('lote', '=', $idoc)
            ->first();
        $idcompra = $lotes->ID_DOCUMENTO;

        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idcompra);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idcompra);

        //dd($ordencompra);

        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar  Comprobante');

        if ($_POST) {

            try {
                DB::beginTransaction();

                $fedocumento_ap = FeDocumento::from(DB::raw('FE_DOCUMENTO WITH (UPDLOCK, HOLDLOCK)'))
                    ->where('ID_DOCUMENTO', '=', $idoc)
                    ->whereIn('COD_ESTADO', ['ETM0000000000008', 'ETM0000000000005'])
                    ->first();
                if ($fedocumento_ap) {
                    DB::rollBack();
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                }

                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $idoc . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $idoc;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $idoc;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }

                $nro_cuenta_contable = $request['nro_cuenta_contable'];
                FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,
                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                $lotes = FeRefAsoc::where('lote', '=', $idoc)
                    ->pluck('ID_DOCUMENTO')
                    ->toArray();

                $lotesr = FeRefAsoc::where('lote', '=', $idoc)
                    ->first();
                $idcompra = $lotesr->ID_DOCUMENTO;

                $documento_top = CMPOrden::where('COD_ORDEN', '=', $idcompra)->first();

                $conexionbd = 'sqlsrv';
                if ($documento_top->COD_CENTRO == 'CEN0000000000004') { //rioja
                    $conexionbd = 'sqlsrv_r';
                } else {
                    if ($documento_top->COD_CENTRO == 'CEN0000000000006') { //bellavista
                        $conexionbd = 'sqlsrv_b';
                    }
                }

                //enviar tablas de fe_documento y fe_detalledocuemto
                if ($documento_top->COD_CENTRO == 'CEN0000000000004' || $documento_top->COD_CENTRO == 'CEN0000000000006') { //rioja
                    //dd($conexionbd);
                    //FE_DOCUENTO
                    $referenciaAsocQuery = FeDocumento::select('ID_DOCUMENTO'
                        , 'DOCUMENTO_ITEM'
                        , 'RUC_PROVEEDOR'
                        , 'RZ_PROVEEDOR'
                        , 'TIPO_CLIENTE'
                        , 'ID_CLIENTE'
                        , 'NOMBRE_CLIENTE'
                        , 'DIRECCION_CLIENTE'
                        , 'NUM_DOC_VENTA'
                        , 'SERIE'
                        , 'NUMERO'
                        , 'ID_TIPO_DOC'
                        , 'FEC_VENTA'
                        , 'FEC_VENCI_PAGO'
                        , 'FORMA_PAGO'
                        , 'FORMA_PAGO_DIAS'
                        , 'MONEDA'
                        , 'VALOR_TIPO_CAMBIO'
                        , 'VALOR_IGV_ORIG'
                        , 'VALOR_IGV_SOLES'
                        , 'SUB_TOTAL_VENTA_ORIG'
                        , 'SUB_TOTAL_VENTA_SOLES'
                        , 'TOTAL_VENTA_ORIG'
                        , 'TOTAL_VENTA_SOLES'
                        , 'V_EXONERADO'
                        , 'ESTADO'
                        , 'NUM_DOC_ELECT'
                        , 'ES_TRANS_GRATUITA'
                        , 'DES_COM'
                        , 'ES_ANULADO'
                        , 'ENVIADO_EMAIL'
                        , 'ENVIADO_EXTERNO'
                        , 'NRO_ORDEN_COMP'
                        , 'NUM_GUIA'
                        , 'TIPO_DOC_REL'
                        , 'CON_DETRACCION'
                        , 'OBSERVACION'
                        , 'HORA_EMISION'
                        , 'ES_TURISTICO'
                        , 'ES_EXONERADO'
                        , 'GUIA_CLIENTE'
                        , 'GLOSA_DETALE'
                        , 'VALIDACION_SUNAT'
                        , 'ID_MOTIVO_EMISION'
                        , 'MOTIVO_EMISION'
                        , 'MONTO_IMP_BOLSA'
                        , 'MONTO_DETRACCION'
                        , 'MONTO_RETENCION'
                        , 'MONTO_NETO_PAGO'
                        , 'DESCUENTO_I'
                        , 'DESCUENTO'
                        , 'IMPUESTO_2'
                        , 'TIPO_DETRACCION'
                        , 'PORC_DETRACCION'
                        , 'MONTO_ANTICIPO'
                        , 'COD_ESTADO'
                        , 'TXT_ESTADO'
                        , 'COD_EMPR'
                        , 'TXT_EMPR'
                        , 'COD_CONTACTO'
                        , 'TXT_CONTACTO'
                        , 'TXT_PROCEDENCIA'
                        , 'ARCHIVO_XML'
                        , 'ARCHIVO_CDR'
                        , 'ARCHIVO_PDF'
                        , 'success'
                        , 'message'
                        , 'estadoCp'
                        , 'nestadoCp'
                        , 'estadoRuc'
                        , 'nestadoRuc'
                        , 'condDomiRuc'
                        , 'ncondDomiRuc'
                        , 'CODIGO_CDR'
                        , 'RESPUESTA_CDR'
                        , 'ind_ruc'
                        , 'ind_rz'
                        , 'ind_moneda'
                        , 'ind_total'
                        , 'ind_cantidaditem'
                        , 'ind_formapago'
                        , 'ind_errototal'
                        , 'dni_usuariocontacto'
                        , 'usuario_pa'
                        , 'usuario_uc'
                        , 'usuario_ap'
                        , 'usuario_pr'
                        , 'usuario_ex'
                        , 'mensaje_exuc'
                        , 'mensaje_exap'
                        , 'mensaje_exadm'
                        , 'ind_email_uc'
                        , 'ind_email_ap'
                        , 'ind_email_adm'
                        , 'ind_email_clap'
                        , 'ind_email_ba'
                        , 'ind_observacion'
                        , 'area_observacion'
                        , 'OPERACION'
                        , 'PERCEPCION'
                        , 'usuario_tes'
                        , 'LOTE'
                        , 'TXT_REFERENCIA')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();


                    //dd($referenciaAsocQuery);
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsert = $referenciaAsocQuery->toArray();
                    //dd($dataToInsert);

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DOCUMENTO')->insert($dataToInsert);


                    //FE_DETALLE_DOCUENTO
                    $referenciaAsocQueryd = FeDetalleDocumento::select('*')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertd = $referenciaAsocQueryd->toArray();

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DETALLE_DOCUMENTO')->insert($dataToInsertd);


                    //FE_REFENCIA_DOC
                    $referenciaAsocQueryr = FeRefAsoc::select('LOTE', 'ID_DOCUMENTO', 'ESTATUS', 'COD_ESTADO', 'OPERACION', 'TOTAL_MERGE')
                        ->where('LOTE', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertr = $referenciaAsocQueryr->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_REF_ASOC')->insert($dataToInsertr);

                    //CMPDocAsociarCompra
                    $referenciaAsocQueryac = CMPDocAsociarCompra::select('COD_ORDEN', 'COD_CATEGORIA_DOCUMENTO', 'NOM_CATEGORIA_DOCUMENTO', 'IND_OBLIGATORIO', 'TXT_FORMATO', 'TXT_ASIGNADO', 'COD_USUARIO_CREA_AUD', 'COD_ESTADO', 'TIP_DOC')
                        ->where('COD_ORDEN', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInserac = $referenciaAsocQueryac->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('CMP.DOC_ASOCIAR_COMPRA')->insert($dataToInserac);


                }

                DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                    ->where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)
                    ->update(
                        [
                            'IND_NOTIFICACION_CLIENTE' => 1
                        ]);

                if ($documento_top->COD_CENTRO == 'CEN0000000000004') {

                    $iddocumento_sel = $fedocumento->ID_DOCUMENTO;
                    DB::connection($conexionbd)->statement("
                        UPDATE FE_DOCUMENTO 
                        SET COD_CONTACTO = 'ITTR000000000212'
                        WHERE 1=1
                          AND RUC_PROVEEDOR IN ('20600004027','20602740278')
                          AND COD_ESTADO = 'ETM0000000000005' 
                          AND COD_CONTACTO <> 'ITTR000000000212'
                          AND FEC_VENTA >='2025-07-01'
                    ");

                }


                DB::commit();
                Session::flash('operacion_id', 'ORDEN_COMPRA_ANTICIPO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $pedido_id . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'ORDEN_COMPRA_ANTICIPO');
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {


            $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idcompra);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();

            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);
            //DD($archivospdf);

            //orden de ingreso
            $orden_f = CMPOrden::where('COD_ORDEN', '=', $idcompra)->first();
            $conexionbd = 'sqlsrv';
            if ($orden_f->COD_CENTRO == 'CEN0000000000004') { //rioja
                $conexionbd = 'sqlsrv_r';
            } else {
                if ($orden_f->COD_CENTRO == 'CEN0000000000006') { //bellavista
                    $conexionbd = 'sqlsrv_b';
                }
            }
            $referencia = DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA', '=', $ordencompra->COD_ORDEN)
                ->orderBy('COD_TABLA_ASOC', 'desc')
                ->where('COD_TABLA_ASOC', 'like', '%OI%')->first();

            $ordeningreso = array();
            if (count($referencia) > 0) {
                $ordeningreso = DB::connection($conexionbd)->table('CMP.ORDEN')->where('COD_ORDEN', '=', $referencia->COD_TABLA_ASOC)->first();
            }


            //ORDEN DE SALIDA

            $empresa_relacionada = STDEmpresa::where('NRO_DOCUMENTO', '=', $fedocumento->RUC_PROVEEDOR)
                ->where('IND_RELACIONADO', '=', 1)
                ->first();
            $ordensalida = array();


            if (count($empresa_relacionada) > 0) {

                $documento_venta = DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                    ->where('NRO_SERIE', '=', $fedocumento->SERIE)
                    ->where('NRO_DOC', '=', $fedocumento->NUMERO)
                    ->where('COD_EMPR_EMISOR', '=', $empresa_relacionada->COD_EMPR)
                    ->first();

                if (count($documento_venta) > 0) {


                    $referencia_venta = DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA', '=', $documento_venta->COD_DOCUMENTO_CTBLE)
                        ->where(function ($query) {
                            $query->where('COD_TABLA_ASOC', 'like', '%VR%')
                                ->orWhere('COD_TABLA_ASOC', 'like', '%VL%');
                        })->first();

                    if (count($referencia_venta) > 0) {
                        $referencia_os = DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA', '=', $referencia_venta->COD_TABLA_ASOC)
                            ->where('COD_TABLA_ASOC', 'like', '%OS%')->first();


                        if (count($referencia_os) > 0) {
                            $ordensalida = DB::connection($conexionbd)->table('CMP.ORDEN')->where('COD_ORDEN', '=', $referencia_os->COD_TABLA_ASOC)->first();
                        }
                    }
                }
            }


            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $ordencompra_t = CMPOrden::where('COD_ORDEN', '=', $idcompra)->first();
            $codigo_sunat = 'I';
            if ($ordencompra_t->IND_VARIAS_ENTREGAS == 0) {
                $codigo_sunat = 'N';
            }
            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();
            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $ordencompra_f = CMPOrden::where('COD_ORDEN', '=', $idcompra)->first();


            //Archivo multiple


            // Construir el array de URLs
            $initialPreview = [];
            foreach ($archivospdf as $archivo) {
                $initialPreview[] = route('serve-fileordencompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO]);
            }
            $initialPreviewConfig = [];
            foreach ($archivospdf as $key => $archivo) {
                $initialPreviewConfig[] = [
                    'type' => "pdf",
                    'caption' => $archivo->NOMBRE_ARCHIVO,
                    'downloadUrl' => route('serve-fileordencompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO])
                ];
            }

            $ordencompra = CMPOrden::where('COD_ORDEN', $idcompra)->first();
            $empresa_sel = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR_CLIENTE)->first();
            $fereftop1 = FeRefAsoc::where('lote', '=', $idoc)->first();

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA ?? date('Y-m-d')));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA ?? date('Y-m-d')));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');

            //dd($anio_defecto);
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];

            $operacion = TESOperacionCaja::where('COD_OPERACION_CAJA','=',$fedocumento->TXT_REFERENCIA)->first();

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconestibacon',
                [
                    'fedocumento' => $fedocumento,
                    'lote' => $idoc,
                    'empresa_sel' => $empresa_sel,
                    'fereftop1' => $fereftop1,
                    'ordencompra' => $ordencompra,
                    'empresa_relacionada' => $empresa_relacionada,
                    'ordensalida' => $ordensalida,

                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    // NUEVO

                    'initialPreview' => json_encode($initialPreview),
                    'initialPreviewConfig' => json_encode($initialPreviewConfig),

                    'ordeningreso' => $ordeningreso,
                    'linea' => $fedocumento->DOCUMENTO_ITEM,
                    'archivos' => $archivos,
                    'ordencompra_f' => $ordencompra_f,

                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,
                    'ordencompra_t' => $ordencompra_t,


                    'documentohistorial' => $documentohistorial,
                    'archivospdf' => $archivospdf,
                    'detalleordencompra' => $detalleordencompra,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,

                    'archivosanulados' => $archivosanulados,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,

                    'funciones' => $funciones,
                    'funcion' => $funciones,

                    'operacion' => $operacion,

                ]);


        }
    }

    public function actionAprobarContabilidadEstibaContratoa($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $lote = $lote;
        $lotes = FeRefAsoc::where('lote', '=', $idoc)
            ->first();
        $idcompra = $lotes->ID_DOCUMENTO;

        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idcompra);
        $detalleordencompra = $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idcompra);

        //dd($ordencompra);

        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar  Comprobante');

        if ($_POST) {

            try {
                DB::beginTransaction();

                $fedocumento_ap = FeDocumento::from(DB::raw('FE_DOCUMENTO WITH (UPDLOCK, HOLDLOCK)'))
                    ->where('ID_DOCUMENTO', '=', $idoc)
                    ->whereIn('COD_ESTADO', ['ETM0000000000008', 'ETM0000000000005'])
                    ->first();
                if ($fedocumento_ap) {
                    DB::rollBack();
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }



                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                }

                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $idoc . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $idoc;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $idoc;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }

                $nro_cuenta_contable = $request['nro_cuenta_contable'];
                FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,
                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                $lotes = FeRefAsoc::where('lote', '=', $idoc)
                    ->pluck('ID_DOCUMENTO')
                    ->toArray();

                $lotesr = FeRefAsoc::where('lote', '=', $idoc)
                    ->first();
                $idcompra = $lotesr->ID_DOCUMENTO;

                $documento_top = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $idcompra)->first();

                $conexionbd = 'sqlsrv';
                if ($documento_top->COD_CENTRO == 'CEN0000000000004') { //rioja
                    $conexionbd = 'sqlsrv_r';
                } else {
                    if ($documento_top->COD_CENTRO == 'CEN0000000000006') { //bellavista
                        $conexionbd = 'sqlsrv_b';
                    }
                }

                //enviar tablas de fe_documento y fe_detalledocuemto
                if ($documento_top->COD_CENTRO == 'CEN0000000000004' || $documento_top->COD_CENTRO == 'CEN0000000000006') { //rioja
                    //dd($conexionbd);
                    //FE_DOCUENTO
                    $referenciaAsocQuery = FeDocumento::select('ID_DOCUMENTO'
                        , 'DOCUMENTO_ITEM'
                        , 'RUC_PROVEEDOR'
                        , 'RZ_PROVEEDOR'
                        , 'TIPO_CLIENTE'
                        , 'ID_CLIENTE'
                        , 'NOMBRE_CLIENTE'
                        , 'DIRECCION_CLIENTE'
                        , 'NUM_DOC_VENTA'
                        , 'SERIE'
                        , 'NUMERO'
                        , 'ID_TIPO_DOC'
                        , 'FEC_VENTA'
                        , 'FEC_VENCI_PAGO'
                        , 'FORMA_PAGO'
                        , 'FORMA_PAGO_DIAS'
                        , 'MONEDA'
                        , 'VALOR_TIPO_CAMBIO'
                        , 'VALOR_IGV_ORIG'
                        , 'VALOR_IGV_SOLES'
                        , 'SUB_TOTAL_VENTA_ORIG'
                        , 'SUB_TOTAL_VENTA_SOLES'
                        , 'TOTAL_VENTA_ORIG'
                        , 'TOTAL_VENTA_SOLES'
                        , 'V_EXONERADO'
                        , 'ESTADO'
                        , 'NUM_DOC_ELECT'
                        , 'ES_TRANS_GRATUITA'
                        , 'DES_COM'
                        , 'ES_ANULADO'
                        , 'ENVIADO_EMAIL'
                        , 'ENVIADO_EXTERNO'
                        , 'NRO_ORDEN_COMP'
                        , 'NUM_GUIA'
                        , 'TIPO_DOC_REL'
                        , 'CON_DETRACCION'
                        , 'OBSERVACION'
                        , 'HORA_EMISION'
                        , 'ES_TURISTICO'
                        , 'ES_EXONERADO'
                        , 'GUIA_CLIENTE'
                        , 'GLOSA_DETALE'
                        , 'VALIDACION_SUNAT'
                        , 'ID_MOTIVO_EMISION'
                        , 'MOTIVO_EMISION'
                        , 'MONTO_IMP_BOLSA'
                        , 'MONTO_DETRACCION'
                        , 'MONTO_RETENCION'
                        , 'MONTO_NETO_PAGO'
                        , 'DESCUENTO_I'
                        , 'DESCUENTO'
                        , 'IMPUESTO_2'
                        , 'TIPO_DETRACCION'
                        , 'PORC_DETRACCION'
                        , 'MONTO_ANTICIPO'
                        , 'COD_ESTADO'
                        , 'TXT_ESTADO'
                        , 'COD_EMPR'
                        , 'TXT_EMPR'
                        , 'COD_CONTACTO'
                        , 'TXT_CONTACTO'
                        , 'TXT_PROCEDENCIA'
                        , 'ARCHIVO_XML'
                        , 'ARCHIVO_CDR'
                        , 'ARCHIVO_PDF'
                        , 'success'
                        , 'message'
                        , 'estadoCp'
                        , 'nestadoCp'
                        , 'estadoRuc'
                        , 'nestadoRuc'
                        , 'condDomiRuc'
                        , 'ncondDomiRuc'
                        , 'CODIGO_CDR'
                        , 'RESPUESTA_CDR'
                        , 'ind_ruc'
                        , 'ind_rz'
                        , 'ind_moneda'
                        , 'ind_total'
                        , 'ind_cantidaditem'
                        , 'ind_formapago'
                        , 'ind_errototal'
                        , 'dni_usuariocontacto'
                        , 'usuario_pa'
                        , 'usuario_uc'
                        , 'usuario_ap'
                        , 'usuario_pr'
                        , 'usuario_ex'
                        , 'mensaje_exuc'
                        , 'mensaje_exap'
                        , 'mensaje_exadm'
                        , 'ind_email_uc'
                        , 'ind_email_ap'
                        , 'ind_email_adm'
                        , 'ind_email_clap'
                        , 'ind_email_ba'
                        , 'ind_observacion'
                        , 'area_observacion'
                        , 'OPERACION'
                        , 'PERCEPCION'
                        , 'usuario_tes'
                        , 'LOTE'
                        , 'TXT_REFERENCIA')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();


                    //dd($referenciaAsocQuery);
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsert = $referenciaAsocQuery->toArray();
                    //dd($dataToInsert);

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DOCUMENTO')->insert($dataToInsert);


                    //FE_DETALLE_DOCUENTO
                    $referenciaAsocQueryd = FeDetalleDocumento::select('*')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertd = $referenciaAsocQueryd->toArray();

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DETALLE_DOCUMENTO')->insert($dataToInsertd);


                    //FE_REFENCIA_DOC
                    $referenciaAsocQueryr = FeRefAsoc::select('LOTE', 'ID_DOCUMENTO', 'ESTATUS', 'COD_ESTADO', 'OPERACION', 'TOTAL_MERGE')
                        ->where('LOTE', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertr = $referenciaAsocQueryr->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_REF_ASOC')->insert($dataToInsertr);

                    //CMPDocAsociarCompra
                    $referenciaAsocQueryac = CMPDocAsociarCompra::select('COD_ORDEN', 'COD_CATEGORIA_DOCUMENTO', 'NOM_CATEGORIA_DOCUMENTO', 'IND_OBLIGATORIO', 'TXT_FORMATO', 'TXT_ASIGNADO', 'COD_USUARIO_CREA_AUD', 'COD_ESTADO', 'TIP_DOC')
                        ->where('COD_ORDEN', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInserac = $referenciaAsocQueryac->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('CMP.DOC_ASOCIAR_COMPRA')->insert($dataToInserac);


                }


                DB::commit();
                Session::flash('operacion_id', 'CONTRATO_ANTICIPO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $pedido_id . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'CONTRATO_ANTICIPO');
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {


            $detalleordencompra = $this->con_lista_detalle_liquidacion_compra_comprobante_idoc($idcompra);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();

            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);
            //DD($archivospdf);

            //orden de ingreso
            $orden_f = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $idcompra)->first();
            $conexionbd = 'sqlsrv';
            if ($orden_f->COD_CENTRO == 'CEN0000000000004') { //rioja
                $conexionbd = 'sqlsrv_r';
            } else {
                if ($orden_f->COD_CENTRO == 'CEN0000000000006') { //bellavista
                    $conexionbd = 'sqlsrv_b';
                }
            }

            $ordeningreso = array();



            //ORDEN DE SALIDA

            $empresa_relacionada = STDEmpresa::where('NRO_DOCUMENTO', '=', $fedocumento->RUC_PROVEEDOR)
                ->where('IND_RELACIONADO', '=', 1)
                ->first();
            $ordensalida = array();


            if (count($empresa_relacionada) > 0) {

                $documento_venta = DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                    ->where('NRO_SERIE', '=', $fedocumento->SERIE)
                    ->where('NRO_DOC', '=', $fedocumento->NUMERO)
                    ->where('COD_EMPR_EMISOR', '=', $empresa_relacionada->COD_EMPR)
                    ->first();

                if (count($documento_venta) > 0) {


                    $referencia_venta = DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA', '=', $documento_venta->COD_DOCUMENTO_CTBLE)
                        ->where(function ($query) {
                            $query->where('COD_TABLA_ASOC', 'like', '%VR%')
                                ->orWhere('COD_TABLA_ASOC', 'like', '%VL%');
                        })->first();

                    if (count($referencia_venta) > 0) {
                        $referencia_os = DB::connection($conexionbd)->table('CMP.REFERENCIA_ASOC')->where('COD_TABLA', '=', $referencia_venta->COD_TABLA_ASOC)
                            ->where('COD_TABLA_ASOC', 'like', '%OS%')->first();


                        if (count($referencia_os) > 0) {
                            $ordensalida = DB::connection($conexionbd)->table('CMP.ORDEN')->where('COD_ORDEN', '=', $referencia_os->COD_TABLA_ASOC)->first();
                        }
                    }
                }
            }


            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $ordencompra_t = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $idcompra)->first();
            $codigo_sunat = 'I';

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();
            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $ordencompra_f = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $idcompra)->first();


            //Archivo multiple


            // Construir el array de URLs
            $initialPreview = [];
            foreach ($archivospdf as $archivo) {
                $initialPreview[] = route('serve-fileordencompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO]);
            }
            $initialPreviewConfig = [];
            foreach ($archivospdf as $key => $archivo) {
                $initialPreviewConfig[] = [
                    'type' => "pdf",
                    'caption' => $archivo->NOMBRE_ARCHIVO,
                    'downloadUrl' => route('serve-fileordencompraanticipo', ['file' => $archivo->NOMBRE_ARCHIVO])
                ];
            }

            $ordencompra = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', $idcompra)->first();
            $empresa_sel = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR_EMISOR)->first();
            $fereftop1 = FeRefAsoc::where('lote', '=', $idoc)->first();


            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconestibacontrato',
                [
                    'fedocumento' => $fedocumento,
                    'lote' => $idoc,
                    'empresa_sel' => $empresa_sel,
                    'fereftop1' => $fereftop1,
                    'ordencompra' => $ordencompra,
                    'empresa_relacionada' => $empresa_relacionada,
                    'ordensalida' => $ordensalida,

                    'initialPreview' => json_encode($initialPreview),
                    'initialPreviewConfig' => json_encode($initialPreviewConfig),

                    'ordeningreso' => $ordeningreso,
                    'linea' => $fedocumento->DOCUMENTO_ITEM,
                    'archivos' => $archivos,
                    'ordencompra_f' => $ordencompra_f,

                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,
                    'ordencompra_t' => $ordencompra_t,


                    'documentohistorial' => $documentohistorial,
                    'archivospdf' => $archivospdf,
                    'detalleordencompra' => $detalleordencompra,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,

                    'archivosanulados' => $archivosanulados,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,

                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }




    public function actionAprobarContabilidadContratoIntermedio($idopcion, $lote, Request $request)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {

            try {
                DB::beginTransaction();

                $fedocumento_ap = FeDocumento::from(DB::raw('FE_DOCUMENTO WITH (UPDLOCK, HOLDLOCK)'))
                    ->where('ID_DOCUMENTO', '=', $idoc)
                    ->where('COD_ESTADO', '<>', 'ETM0000000000003')
                    ->first();
                if ($fedocumento_ap) {
                    DB::rollBack();
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (!empty($detalles)) {
                    foreach ($detalles as $detalle) {

                        $cabeceras = json_decode($detalle['cabecera'], true);
                        $detalle_asiento = json_decode($detalle['detalle'], true);
                        $generar = true;

                        // Asegurar balance en el detalle del asiento de comisión antes de guardar
                        if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                            $sumDebePost = 0;
                            $sumHaberPost = 0;
                            foreach ($detalle_asiento as $mov) {
                                if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                    $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                    $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                                }
                            }
                            if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                                $diff = round($sumHaberPost - $sumDebePost, 4);
                                $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                                if ($tc <= 0) $tc = 1;
                                foreach ($detalle_asiento as &$mov) {
                                    $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                    if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                        $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                        $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                        break;
                                    }
                                }
                                unset($mov);
                                $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                                $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                            }
                        }

                        foreach ($cabeceras as $cabecera) {

                            $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                            $COD_EMPR = $cabecera['COD_EMPR'];
                            $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                            $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                            $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                            $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                            $NRO_SERIE = $cabecera['NRO_SERIE'];
                            $NRO_DOC = $cabecera['NRO_DOC'];
                            $COD_CENTRO = $cabecera['COD_CENTRO'];
                            $COD_PERIODO = $cabecera['COD_PERIODO'];
                            $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                            $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                            $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                            $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                            $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                            $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                            $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                            $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                            $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                            $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                            $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                            $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                            $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                            $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                            $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                            $IND_ANULADO = $cabecera['IND_ANULADO'];
                            $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                            $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                            $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $cabecera['COD_ESTADO'];
                            $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                            $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                            $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                            $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                            $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                            $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                            $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                            $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                            $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                            $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                            $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                            $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                            $IND_AFECTO = $cabecera['IND_AFECTO'];
                            $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                            $SALDO = $cabecera['SALDO'];
                            $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                            $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                            $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                            $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                            $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                            $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                            $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                            $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                            $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                            $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                            $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                            $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                            $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                            $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                                ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                                : $moneda_asiento_aux;

                            if (!$moneda_asiento_conversion_aux) {
                                $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                            }

                            if ($moneda_asiento_aux && $moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                            }

                            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                            $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $TXT_REFERENCIA)
                                ->where('COD_ESTADO', '=', 1)
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $COD_CATEGORIA_TIPO_ASIENTO)
                                ->where('COD_ASIENTO_MODELO', '=', $COD_ASIENTO_MODELO)
                                ->first();

                            if (!empty($asiento_busqueda)) {
                                break;
                            }

                            if ($generar) {
                                $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                    'I',
                                    Session::get('empresas')->COD_EMPR,
                                    'CEN0000000000001',
                                    $COD_PERIODO,
                                    $tipo_asiento->COD_CATEGORIA,
                                    $tipo_asiento->NOM_CATEGORIA,
                                    '',
                                    $FEC_ASIENTO,
                                    $TXT_GLOSA,
                                    $COD_CATEGORIA_ESTADO_ASIENTO,
                                    $TXT_CATEGORIA_ESTADO_ASIENTO,
                                    $moneda_asiento_aux->COD_CATEGORIA,
                                    $moneda_asiento_aux->NOM_CATEGORIA,
                                    $CAN_TIPO_CAMBIO,
                                    0.0000,
                                    0.0000,
                                    '',
                                    '',
                                    0,
                                    $COD_ASIENTO_MODELO,
                                    $TXT_TIPO_REFERENCIA,
                                    $TXT_REFERENCIA,
                                    1,
                                    Session::get('usuario')->id,
                                    '',
                                    '',
                                    $empresa_doc_asiento_aux ? $empresa_doc_asiento_aux->COD_EMPR : '',
                                    $empresa_doc_asiento_aux ? $empresa_doc_asiento_aux->NOM_EMPR : '',
                                    $tipo_doc_asiento_aux ? $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                    $tipo_doc_asiento_aux ? $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                    $NRO_SERIE,
                                    $NRO_DOC,
                                    $FEC_DETRACCION,
                                    $NRO_DETRACCION,
                                    $CAN_DESCUENTO_DETRACCION,
                                    $CAN_TOTAL_DETRACCION,
                                    isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                    isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                    $NRO_SERIE_REF,
                                    $NRO_DOC_REF,
                                    $FEC_VENCIMIENTO,
                                    0,
                                    $moneda_asiento_conversion_aux ? $moneda_asiento_conversion_aux->COD_CATEGORIA : '',
                                    $moneda_asiento_conversion_aux ? $moneda_asiento_conversion_aux->NOM_CATEGORIA : ''
                                );
                                if (empty($codAsiento) || trim($codAsiento) === '') {
                                    throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            } else {
                                $codAsiento = '';
                            }
                        }

                        if (!empty($codAsiento)) {
                            $contador = 0;
                            foreach ($detalle_asiento as $movimiento) {
                                $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                                $COD_EMPR = $movimiento['COD_EMPR'];
                                $COD_CENTRO = $movimiento['COD_CENTRO'];
                                $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                                $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                                $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                                $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                                $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                                $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                                $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                                $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                                $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                                $NRO_LINEA = $movimiento['NRO_LINEA'];
                                $COD_CUO = $movimiento['COD_CUO'];
                                $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                                $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                                $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                                $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                                $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                                $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                                $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                                $COD_ESTADO = $movimiento['COD_ESTADO'];
                                $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                                $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                                $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                                $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                                $COD_LOTE = $movimiento['COD_LOTE'];
                                $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                                $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                                $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                                $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                                $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                                if (((int)$COD_ESTADO) === 1) {
                                    $contador++;

                                    $params = array(
                                        'op' => 'I',
                                        'empresa' => Session::get('empresas')->COD_EMPR,
                                        'centro' => 'CEN0000000000001',
                                        'asiento' => $codAsiento,
                                        'cuenta' => $COD_CUENTA_CONTABLE,
                                        'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                        'glosa' => $TXT_GLOSA,
                                        'debeMN' => $CAN_DEBE_MN,
                                        'haberMN' => $CAN_HABER_MN,
                                        'debeME' => $CAN_DEBE_ME,
                                        'haberME' => $CAN_HABER_ME,
                                        'linea' => $contador,
                                        'codCuo' => '',
                                        'indExtorno' => 0,
                                        'txtTipoReferencia' => '',
                                        'txtReferencia' => '',
                                        'codEstado' => $COD_ESTADO,
                                        'codUsuario' => Session::get('usuario')->id,
                                        'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                        'codOrdenRef' => $COD_ORDEN_REF,
                                        'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                        'codProducto' => $COD_PRODUCTO,
                                        'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                        'codLote' => $COD_LOTE,
                                        'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                    );

                                    $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                    if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                        throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                    }
                                }
                            }
                            $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                        }
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();
                }

                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {
                        $contadorArchivos = Archivo::count();
                        $prefijocarperta = $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $idoc;
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $idoc;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                    }
                }

                $nro_cuenta_contable = $request['nro_cuenta_contable'];
                FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,
                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización

                $lotes = FeRefAsoc::where('lote', '=', $idoc)
                    ->pluck('ID_DOCUMENTO')
                    ->toArray();
                $documento_asociados = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
                $documento_top = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();
                $conexionbd = 'sqlsrv';
                if ($documento_top && $documento_top->COD_CENTRO == 'CEN0000000000004') { //rioja
                    $conexionbd = 'sqlsrv_r';
                } else {
                    if ($documento_top && $documento_top->COD_CENTRO == 'CEN0000000000006') { //bellavista
                        $conexionbd = 'sqlsrv_b';
                    }
                }

                //enviar tablas de fe_documento y fe_detalledocuemto
                if ($documento_top && ($documento_top->COD_CENTRO == 'CEN0000000000004' || $documento_top->COD_CENTRO == 'CEN0000000000006')) { //rioja o bellavista
                    //FE_DOCUMENTO
                    $referenciaAsocQuery = FeDocumento::select('ID_DOCUMENTO'
                        , 'DOCUMENTO_ITEM'
                        , 'RUC_PROVEEDOR'
                        , 'RZ_PROVEEDOR'
                        , 'TIPO_CLIENTE'
                        , 'ID_CLIENTE'
                        , 'NOMBRE_CLIENTE'
                        , 'DIRECCION_CLIENTE'
                        , 'NUM_DOC_VENTA'
                        , 'SERIE'
                        , 'NUMERO'
                        , 'ID_TIPO_DOC'
                        , 'FEC_VENTA'
                        , 'FEC_VENCI_PAGO'
                        , 'FORMA_PAGO'
                        , 'FORMA_PAGO_DIAS'
                        , 'MONEDA'
                        , 'VALOR_TIPO_CAMBIO'
                        , 'VALOR_IGV_ORIG'
                        , 'VALOR_IGV_SOLES'
                        , 'SUB_TOTAL_VENTA_ORIG'
                        , 'SUB_TOTAL_VENTA_SOLES'
                        , 'TOTAL_VENTA_ORIG'
                        , 'TOTAL_VENTA_SOLES'
                        , 'V_EXONERADO'
                        , 'ESTADO'
                        , 'NUM_DOC_ELECT'
                        , 'ES_TRANS_GRATUITA'
                        , 'DES_COM'
                        , 'ES_ANULADO'
                        , 'ENVIADO_EMAIL'
                        , 'ENVIADO_EXTERNO'
                        , 'NRO_ORDEN_COMP'
                        , 'NUM_GUIA'
                        , 'TIPO_DOC_REL'
                        , 'CON_DETRACCION'
                        , 'OBSERVACION'
                        , 'HORA_EMISION'
                        , 'ES_TURISTICO'
                        , 'ES_EXONERADO'
                        , 'GUIA_CLIENTE'
                        , 'GLOSA_DETALE'
                        , 'VALIDACION_SUNAT'
                        , 'ID_MOTIVO_EMISION'
                        , 'MOTIVO_EMISION'
                        , 'MONTO_IMP_BOLSA'
                        , 'MONTO_DETRACCION'
                        , 'MONTO_RETENCION'
                        , 'MONTO_NETO_PAGO'
                        , 'DESCUENTO_I'
                        , 'DESCUENTO'
                        , 'IMPUESTO_2'
                        , 'TIPO_DETRACCION'
                        , 'PORC_DETRACCION'
                        , 'MONTO_ANTICIPO'
                        , 'COD_ESTADO'
                        , 'TXT_ESTADO'
                        , 'COD_EMPR'
                        , 'TXT_EMPR'
                        , 'COD_CONTACTO'
                        , 'TXT_CONTACTO'
                        , 'TXT_PROCEDENCIA'
                        , 'ARCHIVO_XML'
                        , 'ARCHIVO_CDR'
                        , 'ARCHIVO_PDF'
                        , 'success'
                        , 'message'
                        , 'estadoCp'
                        , 'nestadoCp'
                        , 'estadoRuc'
                        , 'nestadoRuc'
                        , 'condDomiRuc'
                        , 'ncondDomiRuc'
                        , 'CODIGO_CDR'
                        , 'RESPUESTA_CDR'
                        , 'ind_ruc'
                        , 'ind_rz'
                        , 'ind_moneda'
                        , 'ind_total'
                        , 'ind_cantidaditem'
                        , 'ind_formapago'
                        , 'ind_errototal'
                        , 'dni_usuariocontacto'
                        , 'usuario_pa'
                        , 'usuario_uc'
                        , 'usuario_ap'
                        , 'usuario_pr'
                        , 'usuario_ex'
                        , 'mensaje_exuc'
                        , 'mensaje_exap'
                        , 'mensaje_exadm'
                        , 'ind_email_uc'
                        , 'ind_email_ap'
                        , 'ind_email_adm'
                        , 'ind_email_clap'
                        , 'ind_email_ba'
                        , 'ind_observacion'
                        , 'area_observacion'
                        , 'OPERACION'
                        , 'PERCEPCION'
                        , 'usuario_tes'
                        , 'LOTE'
                        , 'TXT_REFERENCIA')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();

                    $dataToInsert = $referenciaAsocQuery->toArray();
                    DB::connection($conexionbd)->table('FE_DOCUMENTO')->insert($dataToInsert);

                    //FE_DETALLE_DOCUMENTO
                    $referenciaAsocQueryd = FeDetalleDocumento::select('*')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();
                    $dataToInsertd = $referenciaAsocQueryd->toArray();
                    DB::connection($conexionbd)->table('FE_DETALLE_DOCUMENTO')->insert($dataToInsertd);

                    //FE_REF_ASOC
                    $referenciaAsocQueryr = FeRefAsoc::select('LOTE', 'ID_DOCUMENTO', 'ESTATUS', 'COD_ESTADO', 'OPERACION', 'TOTAL_MERGE')
                        ->where('LOTE', '=', $idoc)
                        ->get();
                    $dataToInsertr = $referenciaAsocQueryr->toArray();
                    DB::connection($conexionbd)->table('FE_REF_ASOC')->insert($dataToInsertr);

                    //CMP.DOC_ASOCIAR_COMPRA
                    $referenciaAsocQueryac = CMPDocAsociarCompra::select('COD_ORDEN', 'COD_CATEGORIA_DOCUMENTO', 'NOM_CATEGORIA_DOCUMENTO', 'IND_OBLIGATORIO', 'TXT_FORMATO', 'TXT_ASIGNADO', 'COD_USUARIO_CREA_AUD', 'COD_ESTADO', 'TIP_DOC')
                        ->where('COD_ORDEN', '=', $idoc)
                        ->get();
                    $dataToInserac = $referenciaAsocQueryac->toArray();
                    DB::connection($conexionbd)->table('CMP.DOC_ASOCIAR_COMPRA')->insert($dataToInserac);
                }

                if ($documento_top) {
                    DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                        ->where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)
                        ->update(
                            [
                                'IND_NOTIFICACION_CLIENTE' => 1
                            ]);

                    if ($documento_top->COD_CENTRO == 'CEN0000000000004') {
                        DB::connection($conexionbd)->statement("
                            UPDATE FE_DOCUMENTO 
                            SET COD_CONTACTO = 'ITTR000000000212'
                            WHERE 1=1
                              AND RUC_PROVEEDOR IN ('20600004027','20602740278')
                              AND COD_ESTADO = 'ETM0000000000005' 
                              AND COD_CONTACTO <> 'ITTR000000000212'
                              AND FEC_VENTA >='2025-07-01'
                        ");
                    }
                }

                DB::commit();
                Session::flash('operacion_id', 'CONTRATO_INTERMEDIO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $pedido_id . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'CONTRATO_INTERMEDIO');
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }

        } else {

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();

            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_GLOSA', '=', 'O')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');

            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();

            $lotes = FeRefAsoc::where('lote', '=', $idoc)
                ->pluck('ID_DOCUMENTO')
                ->toArray();
            $documento_asociados = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
            $documento_top = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();
            $ordencompra = $documento_top;
            $empresa_contrato = STDEmpresa::where('COD_EMPR', '=', ($documento_top ? $documento_top->COD_EMPR_EMISOR : ''))->first();
            if (empty($empresa_contrato)) {
                $empresa_contrato = STDEmpresa::where('NOM_EMPR', 'like', '%FULL LOGISTICS%')->first();
            }

            $linea = $fedocumento->DOCUMENTO_ITEM;

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            } else {
                $asiento_reparable_reversion = [[], [], []];
                $asiento_deduccion = [[], [], []];
                $asiento_percepcion = [[], [], []];
            }

            $ind_reversion = 'N';

            $asiento_reparable = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':ind_recalcular' => $ind_recalcular,
                    ':ind_reversion' => $ind_reversion,
                    ':usuario' => $usuario
                ]
            );

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconestibaconinter',
                [
                    'fedocumento' => $fedocumento,
                    'detalleordencompra' => $detalleordencompra,
                    'documento_asociados' => $documento_asociados,
                    'documento_top' => $documento_top,
                    'ordencompra' => $ordencompra,
                    'empresa_contrato' => $empresa_contrato,
                    'lote' => $lote,
                    'archivospdf' => $archivospdf,
                    'trabajador' => $trabajador,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,
                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,

                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,

                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,

                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_descuento' => $combo_descuento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,

                    'funciones' => $funciones,
                    'funcion' => $funciones,
                ]);

        }
    }

    public function actionAprobarContabilidadEstiba($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {

            try {
                DB::beginTransaction();

                $fedocumento_ap = FeDocumento::from(DB::raw('FE_DOCUMENTO WITH (UPDLOCK, HOLDLOCK)'))
                    ->where('ID_DOCUMENTO', '=', $idoc)
                    ->whereIn('COD_ESTADO', ['ETM0000000000008', 'ETM0000000000005'])
                    ->first();
                if ($fedocumento_ap) {
                    DB::rollBack();
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                }

                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $idoc . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $idoc;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $file->getClientOriginalName();
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $idoc;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }

                $nro_cuenta_contable = $request['nro_cuenta_contable'];
                FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,
                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                $lotes = FeRefAsoc::where('lote', '=', $idoc)
                    ->pluck('ID_DOCUMENTO')
                    ->toArray();
                $documento_asociados = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
                $documento_top = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();
                $conexionbd = 'sqlsrv';
                if ($documento_top->COD_CENTRO == 'CEN0000000000004') { //rioja
                    $conexionbd = 'sqlsrv_r';
                } else {
                    if ($documento_top->COD_CENTRO == 'CEN0000000000006') { //bellavista
                        $conexionbd = 'sqlsrv_b';
                    }
                }

                //enviar tablas de fe_documento y fe_detalledocuemto
                if ($documento_top->COD_CENTRO == 'CEN0000000000004' || $documento_top->COD_CENTRO == 'CEN0000000000006') { //rioja
                    //dd($conexionbd);
                    //FE_DOCUENTO
                    $referenciaAsocQuery = FeDocumento::select('ID_DOCUMENTO'
                        , 'DOCUMENTO_ITEM'
                        , 'RUC_PROVEEDOR'
                        , 'RZ_PROVEEDOR'
                        , 'TIPO_CLIENTE'
                        , 'ID_CLIENTE'
                        , 'NOMBRE_CLIENTE'
                        , 'DIRECCION_CLIENTE'
                        , 'NUM_DOC_VENTA'
                        , 'SERIE'
                        , 'NUMERO'
                        , 'ID_TIPO_DOC'
                        , 'FEC_VENTA'
                        , 'FEC_VENCI_PAGO'
                        , 'FORMA_PAGO'
                        , 'FORMA_PAGO_DIAS'
                        , 'MONEDA'
                        , 'VALOR_TIPO_CAMBIO'
                        , 'VALOR_IGV_ORIG'
                        , 'VALOR_IGV_SOLES'
                        , 'SUB_TOTAL_VENTA_ORIG'
                        , 'SUB_TOTAL_VENTA_SOLES'
                        , 'TOTAL_VENTA_ORIG'
                        , 'TOTAL_VENTA_SOLES'
                        , 'V_EXONERADO'
                        , 'ESTADO'
                        , 'NUM_DOC_ELECT'
                        , 'ES_TRANS_GRATUITA'
                        , 'DES_COM'
                        , 'ES_ANULADO'
                        , 'ENVIADO_EMAIL'
                        , 'ENVIADO_EXTERNO'
                        , 'NRO_ORDEN_COMP'
                        , 'NUM_GUIA'
                        , 'TIPO_DOC_REL'
                        , 'CON_DETRACCION'
                        , 'OBSERVACION'
                        , 'HORA_EMISION'
                        , 'ES_TURISTICO'
                        , 'ES_EXONERADO'
                        , 'GUIA_CLIENTE'
                        , 'GLOSA_DETALE'
                        , 'VALIDACION_SUNAT'
                        , 'ID_MOTIVO_EMISION'
                        , 'MOTIVO_EMISION'
                        , 'MONTO_IMP_BOLSA'
                        , 'MONTO_DETRACCION'
                        , 'MONTO_RETENCION'
                        , 'MONTO_NETO_PAGO'
                        , 'DESCUENTO_I'
                        , 'DESCUENTO'
                        , 'IMPUESTO_2'
                        , 'TIPO_DETRACCION'
                        , 'PORC_DETRACCION'
                        , 'MONTO_ANTICIPO'
                        , 'COD_ESTADO'
                        , 'TXT_ESTADO'
                        , 'COD_EMPR'
                        , 'TXT_EMPR'
                        , 'COD_CONTACTO'
                        , 'TXT_CONTACTO'
                        , 'TXT_PROCEDENCIA'
                        , 'ARCHIVO_XML'
                        , 'ARCHIVO_CDR'
                        , 'ARCHIVO_PDF'
                        , 'success'
                        , 'message'
                        , 'estadoCp'
                        , 'nestadoCp'
                        , 'estadoRuc'
                        , 'nestadoRuc'
                        , 'condDomiRuc'
                        , 'ncondDomiRuc'
                        , 'CODIGO_CDR'
                        , 'RESPUESTA_CDR'
                        , 'ind_ruc'
                        , 'ind_rz'
                        , 'ind_moneda'
                        , 'ind_total'
                        , 'ind_cantidaditem'
                        , 'ind_formapago'
                        , 'ind_errototal'
                        , 'dni_usuariocontacto'
                        , 'usuario_pa'
                        , 'usuario_uc'
                        , 'usuario_ap'
                        , 'usuario_pr'
                        , 'usuario_ex'
                        , 'mensaje_exuc'
                        , 'mensaje_exap'
                        , 'mensaje_exadm'
                        , 'ind_email_uc'
                        , 'ind_email_ap'
                        , 'ind_email_adm'
                        , 'ind_email_clap'
                        , 'ind_email_ba'
                        , 'ind_observacion'
                        , 'area_observacion'
                        , 'OPERACION'
                        , 'PERCEPCION'
                        , 'usuario_tes'
                        , 'LOTE'
                        , 'TXT_REFERENCIA')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();


                    //dd($referenciaAsocQuery);
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsert = $referenciaAsocQuery->toArray();
                    //dd($dataToInsert);

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DOCUMENTO')->insert($dataToInsert);


                    //FE_DETALLE_DOCUENTO
                    $referenciaAsocQueryd = FeDetalleDocumento::select('*')
                        ->where('ID_DOCUMENTO', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertd = $referenciaAsocQueryd->toArray();

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DETALLE_DOCUMENTO')->insert($dataToInsertd);


                    //FE_REFENCIA_DOC
                    $referenciaAsocQueryr = FeRefAsoc::select('LOTE', 'ID_DOCUMENTO', 'ESTATUS', 'COD_ESTADO', 'OPERACION', 'TOTAL_MERGE')
                        ->where('LOTE', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertr = $referenciaAsocQueryr->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_REF_ASOC')->insert($dataToInsertr);

                    //CMPDocAsociarCompra
                    $referenciaAsocQueryac = CMPDocAsociarCompra::select('COD_ORDEN', 'COD_CATEGORIA_DOCUMENTO', 'NOM_CATEGORIA_DOCUMENTO', 'IND_OBLIGATORIO', 'TXT_FORMATO', 'TXT_ASIGNADO', 'COD_USUARIO_CREA_AUD', 'COD_ESTADO', 'TIP_DOC')
                        ->where('COD_ORDEN', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInserac = $referenciaAsocQueryac->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('CMP.DOC_ASOCIAR_COMPRA')->insert($dataToInserac);


                }

                DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                    ->where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)
                    ->update(
                        [
                            'IND_NOTIFICACION_CLIENTE' => 1
                        ]);

                if ($documento_top->COD_CENTRO == 'CEN0000000000004') {

                    $iddocumento_sel = $fedocumento->ID_DOCUMENTO;
                    DB::connection($conexionbd)->statement("
                        UPDATE FE_DOCUMENTO 
                        SET COD_CONTACTO = 'ITTR000000000212'
                        WHERE 1=1
                          AND RUC_PROVEEDOR IN ('20600004027','20602740278')
                          AND COD_ESTADO = 'ETM0000000000005' 
                          AND COD_CONTACTO <> 'ITTR000000000212'
                          AND FEC_VENTA >='2025-07-01'
                    ");

                }


                DB::commit();
                Session::flash('operacion_id', 'ESTIBA');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $pedido_id . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'ESTIBA');
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            //lectura del cdr
            //$prefijocarperta        =   $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);
            //$lecturacdr             =   $this->lectura_cdr_archivo($idoc,$this->pathFiles,$prefijocarperta,$ordencompra->NRO_DOCUMENTO_CLIENTE);

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            //$tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);


            //dd($archivospdf);

            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();


            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';


            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_GLOSA', '=', 'O')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');

            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();

            $lotes = FeRefAsoc::where('lote', '=', $idoc)
                ->pluck('ID_DOCUMENTO')
                ->toArray();
            $documento_asociados = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
            $documento_top = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();

            $linea = $fedocumento->DOCUMENTO_ITEM;

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            //$combo_empresa = $this->gn_combo_empresa_xcliprov('Seleccione Proveedor', '', 'P');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();
                //dd($asiento_existe_reparable);

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            $asiento_reparable = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':ind_recalcular' => $ind_recalcular,
                    ':ind_reversion' => $ind_reversion,
                    ':usuario' => $usuario
                ]
            );

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconestiba',
                [
                    'fedocumento' => $fedocumento,

                    'detalleordencompra' => $detalleordencompra,
                    'documento_asociados' => $documento_asociados,
                    'documento_top' => $documento_top,
                    'lote' => $lote,
                    'archivospdf' => $archivospdf,
                    'trabajador' => $trabajador,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,
                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    //'tp'                    =>  $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,

                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,

                    //'combo_empresa_proveedor' => $combo_empresa,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,

                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_descuento' => $combo_descuento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }

    public function actionAprobarContabilidadEstibaComision($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {

            try {
                DB::beginTransaction();

                $fedocumento_ap = FeDocumento::from(DB::raw('FE_DOCUMENTO WITH (UPDLOCK, HOLDLOCK)'))
                    ->where('ID_DOCUMENTO', '=', $idoc)
                    ->whereIn('COD_ESTADO', ['ETM0000000000008', 'ETM0000000000005'])
                    ->first();
                if ($fedocumento_ap) {
                    DB::rollBack();
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                $operacion_id = $request['operacion_id'];

                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                }

                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $idoc . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $idoc;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $idoc;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }

                $nro_cuenta_contable = $request['nro_cuenta_contable'];
                FeDocumento::where('ID_DOCUMENTO', $pedido_id)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000008',
                            'TXT_ESTADO' => 'TERMINADA',
                            'NRO_CUENTA' => $nro_cuenta_contable,
                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                $lotes = FeRefAsoc::where('lote', '=', $idoc)
                    ->pluck('ID_DOCUMENTO')
                    ->toArray();
                $documento_asociados = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->get();
                $documento_top = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $lotes)->first();


                DB::commit();
                Session::flash('operacion_id', $operacion_id);
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $pedido_id . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', $operacion_id);
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {


            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            //$tp                     =   CMPCategoria::where('COD_CATEGORIA','=',$ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);


            //dd($archivospdf);

            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();


            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';


            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_GLOSA', '=', 'O')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');

            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();


            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $prefijocarperta = $this->prefijo_empresa(Session::get('empresas')->COD_EMPR);

            $xmlarchivo = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $lote . '\\' . $fedocumento->ARCHIVO_XML;
            $cdrarchivo = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $lote . '\\' . $fedocumento->ARCHIVO_CDR;
            $pdfarchivo = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $lote . '\\' . $fedocumento->ARCHIVO_PDF;
            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $lote)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();
            $funcion = $this;
            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $lotes = FeRefAsoc::where('lote', '=', $idoc)
                ->pluck('ID_DOCUMENTO')
                ->toArray();
            $documento_asociados = $this->gn_lista_comision_asociados_atendidos($lotes, $idoc);
            $documento_top = $this->gn_lista_comision_asociados_top($lotes);

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            //$combo_empresa = $this->gn_combo_empresa_xcliprov('Seleccione Proveedor', '', 'P');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconestibacomision',
                [
                    'fedocumento' => $fedocumento,

                    'detalleordencompra' => $detalleordencompra,
                    'documento_asociados' => $documento_asociados,
                    'documento_top' => $documento_top,
                    'lote' => $lote,
                    'archivospdf' => $archivospdf,
                    'trabajador' => $trabajador,
                    'linea' => $fedocumento->DOCUMENTO_ITEM,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,
                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    //'tp'                    =>  $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,


                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,

                    //'combo_empresa_proveedor' => $combo_empresa,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,

                    'funciones' => $funciones,
                    'funcion' => $funciones,

                    // NUEVO

                ]);


        }
    }


    public function actionAprobarContabilidadContrato($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {

            try {
                DB::beginTransaction();

                $fedocumento_ap = FeDocumento::from(DB::raw('FE_DOCUMENTO WITH (UPDLOCK, HOLDLOCK)'))
                    ->where('ID_DOCUMENTO', '=', $idoc)
                    ->where('DOCUMENTO_ITEM', '=', $linea)
                    ->where('COD_ESTADO', '<>', 'ETM0000000000003')
                    ->first();
                if ($fedocumento_ap) {
                    DB::rollBack();
                    return Redirect::back()->with('errorurl', 'El documento esta aprobado');
                }

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();

                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();
                }


                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $ordencompra->COD_DOCUMENTO_CTBLE . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $ordencompra->NRO_DOCUMENTO_CLIENTE;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $ordencompra->COD_DOCUMENTO_CTBLE;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }


                $nro_cuenta_contable = $request['nro_cuenta_contable'];


                FeDocumento::where('ID_DOCUMENTO', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,

                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();


                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                //whatsaap para administracion
                $fedocumento_w = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $ordencompra = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)->first();


                $orden = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)->first();


                $conexionbd = 'sqlsrv';
                if ($orden->COD_CENTRO == 'CEN0000000000004') { //rioja
                    $conexionbd = 'sqlsrv_r';
                } else {
                    if ($orden->COD_CENTRO == 'CEN0000000000006') { //bellavista
                        $conexionbd = 'sqlsrv_b';
                    }
                }

                DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                    ->where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)
                    ->update(
                        [
                            'IND_NOTIFICACION_CLIENTE' => 1
                        ]);

                //enviar tablas de fe_documento y fe_detalledocuemto
                if ($orden->COD_CENTRO == 'CEN0000000000004' || $orden->COD_CENTRO == 'CEN0000000000006') { //rioja

                    $referenciaAsocQuery = FeDocumento::select('ID_DOCUMENTO'
                        , 'DOCUMENTO_ITEM'
                        , 'RUC_PROVEEDOR'
                        , 'RZ_PROVEEDOR'
                        , 'TIPO_CLIENTE'
                        , 'ID_CLIENTE'
                        , 'NOMBRE_CLIENTE'
                        , 'DIRECCION_CLIENTE'
                        , 'NUM_DOC_VENTA'
                        , 'SERIE'
                        , 'NUMERO'
                        , 'ID_TIPO_DOC'
                        , 'FEC_VENTA'
                        , 'FEC_VENCI_PAGO'
                        , 'FORMA_PAGO'
                        , 'FORMA_PAGO_DIAS'
                        , 'MONEDA'
                        , 'VALOR_TIPO_CAMBIO'
                        , 'VALOR_IGV_ORIG'
                        , 'VALOR_IGV_SOLES'
                        , 'SUB_TOTAL_VENTA_ORIG'
                        , 'SUB_TOTAL_VENTA_SOLES'
                        , 'TOTAL_VENTA_ORIG'
                        , 'TOTAL_VENTA_SOLES'
                        , 'V_EXONERADO'
                        , 'ESTADO'
                        , 'NUM_DOC_ELECT'
                        , 'ES_TRANS_GRATUITA'
                        , 'DES_COM'
                        , 'ES_ANULADO'
                        , 'ENVIADO_EMAIL'
                        , 'ENVIADO_EXTERNO'
                        , 'NRO_ORDEN_COMP'
                        , 'NUM_GUIA'
                        , 'TIPO_DOC_REL'
                        , 'CON_DETRACCION'
                        , 'OBSERVACION'
                        , 'HORA_EMISION'
                        , 'ES_TURISTICO'
                        , 'ES_EXONERADO'
                        , 'GUIA_CLIENTE'
                        , 'GLOSA_DETALE'
                        , 'VALIDACION_SUNAT'
                        , 'ID_MOTIVO_EMISION'
                        , 'MOTIVO_EMISION'
                        , 'MONTO_IMP_BOLSA'
                        , 'MONTO_DETRACCION'
                        , 'MONTO_RETENCION'
                        , 'MONTO_NETO_PAGO'
                        , 'DESCUENTO_I'
                        , 'DESCUENTO'
                        , 'IMPUESTO_2'
                        , 'TIPO_DETRACCION'
                        , 'PORC_DETRACCION'
                        , 'MONTO_ANTICIPO'
                        , 'COD_ESTADO'
                        , 'TXT_ESTADO'
                        , 'COD_EMPR'
                        , 'TXT_EMPR'
                        , 'COD_CONTACTO'
                        , 'TXT_CONTACTO'
                        , 'TXT_PROCEDENCIA'
                        , 'ARCHIVO_XML'
                        , 'ARCHIVO_CDR'
                        , 'ARCHIVO_PDF'
                        , 'success'
                        , 'message'
                        , 'estadoCp'
                        , 'nestadoCp'
                        , 'estadoRuc'
                        , 'nestadoRuc'
                        , 'condDomiRuc'
                        , 'ncondDomiRuc'
                        , 'CODIGO_CDR'
                        , 'RESPUESTA_CDR'
                        , 'ind_ruc'
                        , 'ind_rz'
                        , 'ind_moneda'
                        , 'ind_total'
                        , 'ind_cantidaditem'
                        , 'ind_formapago'
                        , 'ind_errototal'
                        , 'dni_usuariocontacto'
                        , 'usuario_pa'
                        , 'usuario_uc'
                        , 'usuario_ap'
                        , 'usuario_pr'
                        , 'usuario_ex'
                        , 'mensaje_exuc'
                        , 'mensaje_exap'
                        , 'mensaje_exadm'
                        , 'ind_email_uc'
                        , 'ind_email_ap'
                        , 'ind_email_adm'
                        , 'ind_email_clap'
                        , 'ind_email_ba'
                        , 'ind_observacion'
                        , 'area_observacion'
                        , 'OPERACION'
                        , 'PERCEPCION'
                        , 'usuario_tes'
                        , 'LOTE'
                        , 'TXT_REFERENCIA')
                        ->where('ID_DOCUMENTO', '=', $orden->COD_DOCUMENTO_CTBLE)
                        ->get();


                    //dd($referenciaAsocQuery);
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsert = $referenciaAsocQuery->toArray();
                    //dd($dataToInsert);

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DOCUMENTO')->insert($dataToInsert);

                    //FE_DETALLE_DOCUENTO
                    $referenciaAsocQueryd = FeDetalleDocumento::select('*')
                        ->where('ID_DOCUMENTO', '=', $orden->COD_DOCUMENTO_CTBLE)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertd = $referenciaAsocQueryd->toArray();

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DETALLE_DOCUMENTO')->insert($dataToInsertd);

                    //CMPDocAsociarCompra
                    $referenciaAsocQueryac = CMPDocAsociarCompra::select('COD_ORDEN', 'COD_CATEGORIA_DOCUMENTO', 'NOM_CATEGORIA_DOCUMENTO', 'IND_OBLIGATORIO', 'TXT_FORMATO', 'TXT_ASIGNADO', 'COD_USUARIO_CREA_AUD', 'COD_ESTADO', 'TIP_DOC')
                        ->where('COD_ORDEN', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInserac = $referenciaAsocQueryac->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('CMP.DOC_ASOCIAR_COMPRA')->insert($dataToInserac);


                }


                DB::commit();
                Session::flash('operacion_id', 'CONTRATO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'CONTRATO');
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }

        } else {

            //lectura del cdr
            $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
            //dd($idoc);
            $lecturacdr = $this->lectura_cdr_archivo($idoc, $this->pathFiles, $prefijocarperta, $ordencompra->NRO_DOCUMENTO_CLIENTE);

            if ($fedocumento->nestadoCp === null) {

                $fechaemision = date_format(date_create($fedocumento->FEC_VENTA), 'd/m/Y');
                $token = '';
                if ($prefijocarperta == 'II') {
                    $token = $this->generartoken_ii();
                } else {
                    $token = $this->generartoken_is();
                }
                $rvalidar = $this->validar_xml($token,
                    $fedocumento->ID_CLIENTE,
                    $fedocumento->RUC_PROVEEDOR,
                    $fedocumento->ID_TIPO_DOC,
                    $fedocumento->SERIE,
                    $fedocumento->NUMERO,
                    $fechaemision,
                    $fedocumento->TOTAL_VENTA_ORIG);
                $arvalidar = json_decode($rvalidar, true);
                if (isset($arvalidar['success'])) {

                    if ($arvalidar['success']) {


                        $datares = $arvalidar['data'];

                        if (!isset($datares['estadoCp'])) {
                            return Redirect::back()->with('errorurl', 'Hay fallas en sunat para consultar el XML');
                        }

                        $estadoCp = $datares['estadoCp'];
                        $tablaestacp = Estado::where('tipo', '=', 'estadoCp')->where('codigo', '=', $estadoCp)->first();

                        $estadoRuc = '';
                        $txtestadoRuc = '';
                        $estadoDomiRuc = '';
                        $txtestadoDomiRuc = '';

                        if (isset($datares['estadoRuc'])) {
                            $tablaestaruc = Estado::where('tipo', '=', 'estadoRuc')->where('codigo', '=', $datares['estadoRuc'])->first();
                            $estadoRuc = $tablaestaruc->codigo;
                            $txtestadoRuc = $tablaestaruc->nombre;
                        }
                        if (isset($datares['condDomiRuc'])) {
                            $tablaestaDomiRuc = Estado::where('tipo', '=', 'condDomiRuc')->where('codigo', '=', $datares['condDomiRuc'])->first();
                            $estadoDomiRuc = $tablaestaDomiRuc->codigo;
                            $txtestadoDomiRuc = $tablaestaDomiRuc->nombre;
                        }

                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message'],
                                    'estadoCp' => $tablaestacp->codigo,
                                    'nestadoCp' => $tablaestacp->nombre,
                                    'estadoRuc' => $estadoRuc,
                                    'nestadoRuc' => $txtestadoRuc,
                                    'condDomiRuc' => $estadoDomiRuc,
                                    'ncondDomiRuc' => $txtestadoDomiRuc,
                                ]);
                    } else {
                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message']
                                ]);
                    }
                }

            }

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);


            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();


            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';


            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('TXT_GLOSA', '=', 'O')
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');

            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            //$combo_empresa = $this->gn_combo_empresa_xcliprov('Seleccione Proveedor', '', 'P');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            //dd($mes_defecto);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');


            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            $asiento_reparable = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':ind_recalcular' => $ind_recalcular,
                    ':ind_reversion' => $ind_reversion,
                    ':usuario' => $usuario
                ]
            );

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;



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

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,

                    'detalleordencompra' => $detalleordencompra,
                    'archivospdf' => $archivospdf,
                    'lista_anticipo_merge' => $lista_anticipo_merge,
                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,

                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,

                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,

                    //'combo_empresa_proveedor' => $combo_empresa,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,


                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_descuento' => $combo_descuento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,

                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }

    public function actionAprobarContabilidadNotaCredito($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_nota_credito_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {


            try {

                DB::beginTransaction();

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();

                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                }


                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $ordencompra->COD_DOCUMENTO_CTBLE . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $ordencompra->NRO_DOCUMENTO_CLIENTE;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $ordencompra->COD_DOCUMENTO_CTBLE;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }


                $nro_cuenta_contable = $request['nro_cuenta_contable'];


                FeDocumento::where('ID_DOCUMENTO', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,

                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización

                //whatsaap para administracion
                $fedocumento_w = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $ordencompra = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)->first();

                //$ordencompra        =   CMPOrden::where('COD_ORDEN','=',$pedido_id)->first();

                $empresa = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR)->first();
                $mensaje = 'COMPROBANTE : ' . $fedocumento_w->ID_DOCUMENTO
                    . '%0D%0A' . 'EMPRESA : ' . $empresa->NOM_EMPR . '%0D%0A'
                    . 'PROVEEDOR : ' . $ordencompra->TXT_EMPR_EMISOR . '%0D%0A'
                    . 'ESTADO : ' . $fedocumento_w->TXT_ESTADO . '%0D%0A';


                DB::commit();
                Session::flash('operacion_id', 'NOTA_CREDITO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();

                Session::flash('operacion_id', 'NOTA_CREDITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            //lectura del cdr
            $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
            $lecturacdr = $this->lectura_cdr_archivo($idoc, $this->pathFiles, $prefijocarperta, $ordencompra->NRO_DOCUMENTO_CLIENTE);

            if ($fedocumento->nestadoCp === null) {

                $fechaemision = date_format(date_create($fedocumento->FEC_VENTA), 'd/m/Y');
                $token = '';
                if ($prefijocarperta == 'II') {
                    $token = $this->generartoken_ii();
                } else {
                    $token = $this->generartoken_is();
                }
                $rvalidar = $this->validar_xml($token,
                    $fedocumento->ID_CLIENTE,
                    $fedocumento->RUC_PROVEEDOR,
                    $fedocumento->ID_TIPO_DOC,
                    $fedocumento->SERIE,
                    $fedocumento->NUMERO,
                    $fechaemision,
                    $fedocumento->TOTAL_VENTA_ORIG);
                $arvalidar = json_decode($rvalidar, true);
                if (isset($arvalidar['success'])) {

                    if ($arvalidar['success']) {


                        $datares = $arvalidar['data'];

                        if (!isset($datares['estadoCp'])) {
                            return Redirect::back()->with('errorurl', 'Hay fallas en sunat para consultar el XML');
                        }

                        $estadoCp = $datares['estadoCp'];
                        $tablaestacp = Estado::where('tipo', '=', 'estadoCp')->where('codigo', '=', $estadoCp)->first();

                        $estadoRuc = '';
                        $txtestadoRuc = '';
                        $estadoDomiRuc = '';
                        $txtestadoDomiRuc = '';

                        if (isset($datares['estadoRuc'])) {
                            $tablaestaruc = Estado::where('tipo', '=', 'estadoRuc')->where('codigo', '=', $datares['estadoRuc'])->first();
                            $estadoRuc = $tablaestaruc->codigo;
                            $txtestadoRuc = $tablaestaruc->nombre;
                        }
                        if (isset($datares['condDomiRuc'])) {
                            $tablaestaDomiRuc = Estado::where('tipo', '=', 'condDomiRuc')->where('codigo', '=', $datares['condDomiRuc'])->first();
                            $estadoDomiRuc = $tablaestaDomiRuc->codigo;
                            $txtestadoDomiRuc = $tablaestaDomiRuc->nombre;
                        }

                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message'],
                                    'estadoCp' => $tablaestacp->codigo,
                                    'nestadoCp' => $tablaestacp->nombre,
                                    'estadoRuc' => $estadoRuc,
                                    'nestadoRuc' => $txtestadoRuc,
                                    'condDomiRuc' => $estadoDomiRuc,
                                    'ncondDomiRuc' => $txtestadoDomiRuc,
                                ]);
                    } else {
                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message']
                                ]);
                    }
                }

            }


            $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);


            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();


            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';


            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('TXT_GLOSA', '=', 'O')
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');

            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            //$combo_empresa = $this->gn_combo_empresa_xcliprov('Seleccione Proveedor', '', 'P');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconnotacredito',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,

                    'detalleordencompra' => $detalleordencompra,
                    'archivospdf' => $archivospdf,

                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,

                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,

                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    // NUEVO

                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,


                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }

    public function actionAprobarContabilidadNotaDebito($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_nota_debito_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {


            try {

                DB::beginTransaction();

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();

                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();
                    //LE LLEGA AL USUARIO DE CONTACTO

                }


                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $ordencompra->COD_DOCUMENTO_CTBLE . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $ordencompra->NRO_DOCUMENTO_CLIENTE;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $ordencompra->COD_DOCUMENTO_CTBLE;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }


                $nro_cuenta_contable = $request['nro_cuenta_contable'];


                FeDocumento::where('ID_DOCUMENTO', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,

                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();


                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                //whatsaap para administracion
                $fedocumento_w = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $ordencompra = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)->first();

                //$ordencompra        =   CMPOrden::where('COD_ORDEN','=',$pedido_id)->first();

                $empresa = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR)->first();
                $mensaje = 'COMPROBANTE : ' . $fedocumento_w->ID_DOCUMENTO
                    . '%0D%0A' . 'EMPRESA : ' . $empresa->NOM_EMPR . '%0D%0A'
                    . 'PROVEEDOR : ' . $ordencompra->TXT_EMPR_EMISOR . '%0D%0A'
                    . 'ESTADO : ' . $fedocumento_w->TXT_ESTADO . '%0D%0A';


                DB::commit();
                Session::flash('operacion_id', 'NOTA_DEBITO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();

                Session::flash('operacion_id', 'NOTA_DEBITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            //lectura del cdr
            $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
            $lecturacdr = $this->lectura_cdr_archivo($idoc, $this->pathFiles, $prefijocarperta, $ordencompra->NRO_DOCUMENTO_CLIENTE);

            if ($fedocumento->nestadoCp === null) {

                $fechaemision = date_format(date_create($fedocumento->FEC_VENTA), 'd/m/Y');
                $token = '';
                if ($prefijocarperta == 'II') {
                    $token = $this->generartoken_ii();
                } else {
                    $token = $this->generartoken_is();
                }
                $rvalidar = $this->validar_xml($token,
                    $fedocumento->ID_CLIENTE,
                    $fedocumento->RUC_PROVEEDOR,
                    $fedocumento->ID_TIPO_DOC,
                    $fedocumento->SERIE,
                    $fedocumento->NUMERO,
                    $fechaemision,
                    $fedocumento->TOTAL_VENTA_ORIG);
                $arvalidar = json_decode($rvalidar, true);
                if (isset($arvalidar['success'])) {

                    if ($arvalidar['success']) {


                        $datares = $arvalidar['data'];

                        if (!isset($datares['estadoCp'])) {
                            return Redirect::back()->with('errorurl', 'Hay fallas en sunat para consultar el XML');
                        }

                        $estadoCp = $datares['estadoCp'];
                        $tablaestacp = Estado::where('tipo', '=', 'estadoCp')->where('codigo', '=', $estadoCp)->first();

                        $estadoRuc = '';
                        $txtestadoRuc = '';
                        $estadoDomiRuc = '';
                        $txtestadoDomiRuc = '';

                        if (isset($datares['estadoRuc'])) {
                            $tablaestaruc = Estado::where('tipo', '=', 'estadoRuc')->where('codigo', '=', $datares['estadoRuc'])->first();
                            $estadoRuc = $tablaestaruc->codigo;
                            $txtestadoRuc = $tablaestaruc->nombre;
                        }
                        if (isset($datares['condDomiRuc'])) {
                            $tablaestaDomiRuc = Estado::where('tipo', '=', 'condDomiRuc')->where('codigo', '=', $datares['condDomiRuc'])->first();
                            $estadoDomiRuc = $tablaestaDomiRuc->codigo;
                            $txtestadoDomiRuc = $tablaestaDomiRuc->nombre;
                        }

                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message'],
                                    'estadoCp' => $tablaestacp->codigo,
                                    'nestadoCp' => $tablaestacp->nombre,
                                    'estadoRuc' => $estadoRuc,
                                    'nestadoRuc' => $txtestadoRuc,
                                    'condDomiRuc' => $estadoDomiRuc,
                                    'ncondDomiRuc' => $txtestadoDomiRuc,
                                ]);
                    } else {
                        FeDocumento::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)
                            ->update(
                                [
                                    'success' => $arvalidar['success'],
                                    'message' => $arvalidar['message']
                                ]);
                    }
                }

            }


            $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);


            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();


            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';


            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_GLOSA', '=', 'O')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');

            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            //$combo_empresa = $this->gn_combo_empresa_xcliprov('Seleccione Proveedor', '', 'P');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconnotadebito',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,

                    'detalleordencompra' => $detalleordencompra,
                    'archivospdf' => $archivospdf,

                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,

                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,

                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    // NUEVO

                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,

                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }


    public function actionAprobarContabilidadPG($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_pg_idoc($idoc);
        $detalleordencompra = $this->con_lista_detalle_pg_comprobante_idoc($idoc);


        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Aprobar Comprobante');

        if ($_POST) {


            try {

                DB::beginTransaction();

                $detalles = json_decode($request->input('asientosgenerados'), true);

                if (empty($detalles) || !is_array($detalles)) {
                    throw new \Exception('No se recibieron asientos contables para procesar.');
                }

                foreach ($detalles as $detalle) {

                    $cabeceras = json_decode($detalle['cabecera'], true);
                    $detalle_asiento = json_decode($detalle['detalle'], true);
                    $generar = true;

                    // Asegurar balance en el detalle del asiento de comisión antes de guardar
                    if (!empty($detalle_asiento) && !empty($cabeceras[0])) {
                        $sumDebePost = 0;
                        $sumHaberPost = 0;
                        foreach ($detalle_asiento as $mov) {
                            if (((int)($mov['COD_ESTADO'] ?? 1)) === 1) {
                                $sumDebePost += floatval($mov['CAN_DEBE_MN'] ?? 0);
                                $sumHaberPost += floatval($mov['CAN_HABER_MN'] ?? 0);
                            }
                        }
                        if (abs($sumDebePost - $sumHaberPost) > 0.01 && $sumHaberPost > 0) {
                            $diff = round($sumHaberPost - $sumDebePost, 4);
                            $tc = floatval($cabeceras[0]['CAN_TIPO_CAMBIO'] ?? 1);
                            if ($tc <= 0) $tc = 1;
                            foreach ($detalle_asiento as &$mov) {
                                $cta = trim($mov['TXT_CUENTA_CONTABLE'] ?? '');
                                if (strpos($cta, '639101') === 0 || strpos($cta, '6') === 0) {
                                    $mov['CAN_DEBE_MN'] = round(floatval($mov['CAN_DEBE_MN'] ?? 0) + $diff, 4);
                                    $mov['CAN_DEBE_ME'] = round($mov['CAN_DEBE_MN'] / $tc, 4);
                                    break;
                                }
                            }
                            unset($mov);
                            $cabeceras[0]['CAN_TOTAL_DEBE'] = $sumHaberPost;
                            $cabeceras[0]['CAN_TOTAL_HABER'] = $sumHaberPost;
                        }
                    }

                    foreach ($cabeceras as $cabecera) {

                        $asiento_busqueda = null;

                        if ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] === 'TAS0000000000004') {

                            $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                ->where('COD_ESTADO', '=', 1)
                                ->where('TXT_GLOSA', 'LIKE', '%COMPRA%')
                                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                ->first();

                        } else {

                            if (stripos($cabecera['TXT_GLOSA'], 'DEDUCCION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'LIKE', '%DEDUCCION%')
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                            } else {

                                if (stripos($cabecera['TXT_GLOSA'], 'PERCEPCION')) {

                                    $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                        ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                        ->where('COD_ESTADO', '=', 1)
                                        ->where('TXT_GLOSA', 'LIKE', '%PERCEPCION%')
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                        ->first();

                                } else {

                                    if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION') === false) {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();

                                    } else {

                                        $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                            ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                            ->where('COD_ESTADO', '=', 1)
                                            ->where('TXT_GLOSA', 'LIKE', "%REVERSION%")
                                            ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                            ->first();
                                    }
                                }
                            }
                        }

                        if (empty($asiento_busqueda)) {

                            if (stripos($cabecera['TXT_GLOSA'], 'REPARABLE') and stripos($cabecera['TXT_GLOSA'], 'REVERSION')) {

                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('TXT_GLOSA', 'NOT LIKE', "%REVERSION%")
                                    ->where('TXT_GLOSA', 'LIKE', "%REPARABLE%")
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->first();

                                if (empty($asiento_busqueda)) {
                                    throw new \Exception('No se encontró el asiento reparable previo para generar la reversión.');
                                }
                            } else {
                                $asiento_busqueda = WEBAsiento::from(DB::raw('WEB.asientos WITH (UPDLOCK, HOLDLOCK)'))
                                    ->where('TXT_REFERENCIA', '=', $cabecera['TXT_REFERENCIA'])
                                    ->where('COD_ESTADO', '=', 1)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $cabecera['COD_CATEGORIA_TIPO_ASIENTO'])
                                    ->where('COD_ASIENTO_MODELO', '=', $cabecera['COD_ASIENTO_MODELO'])
                                    ->first();

                                if (!empty($asiento_busqueda)) {
                                    break;
                                }
                            }

                        } else {
                            break;
                        }

                        $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                        $COD_EMPR = $cabecera['COD_EMPR'];
                        $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                        $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                        $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                        $NRO_SERIE = $cabecera['NRO_SERIE'];
                        $NRO_DOC = $cabecera['NRO_DOC'];
                        $COD_CENTRO = $cabecera['COD_CENTRO'];
                        $COD_PERIODO = $cabecera['COD_PERIODO'];
                        $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                        $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                        $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                        $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                        if (!empty($FEC_ASIENTO)) {
                            $tsFec = strtotime($FEC_ASIENTO);
                            if ($tsFec !== false) {
                                $perEmision = CONPeriodo::where('COD_EMPR', '=', $COD_EMPR)
                                    ->where('COD_ANIO', '=', date('Y', $tsFec))
                                    ->where('COD_MES', '=', date('m', $tsFec))
                                    ->where('COD_ESTADO', '=', 1)
                                    ->first();
                                if ($perEmision) {
                                    $COD_PERIODO = $perEmision->COD_PERIODO;
                                }
                            }
                        }
                        $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                        $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                        $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                        $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                        $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                        $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                        if ($COD_CATEGORIA_MONEDA == 'MON0000000000002' || stripos($TXT_GLOSA, 'DOLAR') !== false) {
                            $tcDia = CMPTipoCambio::whereDate('FEC_CAMBIO', '=', date('Y-m-d', strtotime($FEC_ASIENTO)))
                                ->where('COD_ESTADO', '=', 1)
                                ->first();
                            if (!$tcDia || floatval($tcDia->CAN_VENTA) <= 0) {
                                throw new \Exception('Aún no se ha registrado el tipo de cambio del día para la fecha ' . date('d/m/Y', strtotime($FEC_ASIENTO)) . '.');
                            }
                            $CAN_TIPO_CAMBIO = $tcDia->CAN_VENTA;
                        }
                        $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                        $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                        $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                        $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                        $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                        $IND_ANULADO = $cabecera['IND_ANULADO'];
                        $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                        $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                        $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                        $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                        $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                        $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                        $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                        $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                        $COD_ESTADO = $cabecera['COD_ESTADO'];
                        $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                        $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                        $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                        $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                        $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                        $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                        $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                        $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                        $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                        $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                        $IND_AFECTO = $cabecera['IND_AFECTO'];
                        $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                        $SALDO = $cabecera['SALDO'];
                        $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                        $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                        $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                        $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                        $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                        $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                        $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                        $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                        $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                        $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                        $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                        $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                        $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                        $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                        $moneda_asiento_conversion_aux = !empty($COD_CATEGORIA_MONEDA_CONVERSION)
                            ? CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA_CONVERSION)->first()
                            : $moneda_asiento_aux;

                        if (!$moneda_asiento_conversion_aux) {
                            $moneda_asiento_conversion_aux = $moneda_asiento_aux;
                        }

                        if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                            $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                            $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                        }

                        $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                        $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                        $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                        $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                        if ($generar) {
                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
                                'I',
                                Session::get('empresas')->COD_EMPR,
                                'CEN0000000000001',
                                $COD_PERIODO,
                                $tipo_asiento->COD_CATEGORIA,
                                $tipo_asiento->NOM_CATEGORIA,
                                '',
                                $FEC_ASIENTO,
                                $TXT_GLOSA,
                                $COD_CATEGORIA_ESTADO_ASIENTO,
                                $TXT_CATEGORIA_ESTADO_ASIENTO,
                                $moneda_asiento_aux->COD_CATEGORIA,
                                $moneda_asiento_aux->NOM_CATEGORIA,
                                $CAN_TIPO_CAMBIO,
                                0.0000,
                                0.0000,
                                '',
                                '',
                                0,
                                $COD_ASIENTO_MODELO,
                                $TXT_TIPO_REFERENCIA,
                                $TXT_REFERENCIA,
                                1,
                                Session::get('usuario')->id,
                                '',
                                '',
                                $empresa_doc_asiento_aux->COD_EMPR,
                                $empresa_doc_asiento_aux->NOM_EMPR,
                                $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                                $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                                $NRO_SERIE,
                                $NRO_DOC,
                                $FEC_DETRACCION,
                                $NRO_DETRACCION,
                                $CAN_DESCUENTO_DETRACCION,
                                $CAN_TOTAL_DETRACCION,
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                                isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                                $NRO_SERIE_REF,
                                $NRO_DOC_REF,
                                $FEC_VENCIMIENTO,
                                0,
                                $moneda_asiento_conversion_aux->COD_CATEGORIA,
                                $moneda_asiento_conversion_aux->NOM_CATEGORIA
                            );
                            if (empty($codAsiento) || trim($codAsiento) === '') {
                                throw new \Exception('Error al generar la cabecera del asiento. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                            }
                        } else {
                            $codAsiento = '';
                        }
                    }

                    if (!empty($codAsiento)) {
                        $contador = 0;
                        foreach ($detalle_asiento as $movimiento) {
                            $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                            $COD_EMPR = $movimiento['COD_EMPR'];
                            $COD_CENTRO = $movimiento['COD_CENTRO'];
                            $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                            $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                            $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                            $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                            $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                            $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                            $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                            $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                            $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                            $NRO_LINEA = $movimiento['NRO_LINEA'];
                            $COD_CUO = $movimiento['COD_CUO'];
                            $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                            $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                            $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                            $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                            $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                            $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                            $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                            $COD_ESTADO = $movimiento['COD_ESTADO'];
                            $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                            $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                            $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                            $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                            $COD_LOTE = $movimiento['COD_LOTE'];
                            $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                            $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                            $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                            $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                            $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                            if (((int)$COD_ESTADO) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $COD_CUENTA_CONTABLE,
                                    'txtCuenta' => $TXT_CUENTA_CONTABLE,
                                    'glosa' => $TXT_GLOSA,
                                    'debeMN' => $CAN_DEBE_MN,
                                    'haberMN' => $CAN_HABER_MN,
                                    'debeME' => $CAN_DEBE_ME,
                                    'haberME' => $CAN_HABER_ME,
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $COD_ESTADO,
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                                    'codOrdenRef' => $COD_ORDEN_REF,
                                    'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                                    'codProducto' => $COD_PRODUCTO,
                                    'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                                    'codLote' => $COD_LOTE,
                                    'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsiento);
                    }
                }

                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();

                if ($fedocumento->ind_observacion == 1) {
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede aprobar');
                }

                $descripcion = $request['descripcion'];
                if (rtrim(ltrim($descripcion)) != '') {
                    //HISTORIAL DE DOCUMENTO APROBADO
                    $documento = new FeDocumentoHistorial;
                    $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                    $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                    $documento->FECHA = $this->fechaactual;
                    $documento->USUARIO_ID = Session::get('usuario')->id;
                    $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                    $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                    $documento->MENSAJE = $descripcion;
                    $documento->save();

                    //geolocalizacion
                    $device_info = $request['device_info'];
                    $this->con_datos_de_la_pc($device_info, $fedocumento, 'RECOMENDACION POR CONTABILIDAD');
                    //geolocalización


                }


                $filespdf = $request['otros'];
                if (!is_null($filespdf)) {
                    //PDF
                    foreach ($filespdf as $file) {

                        //
                        $contadorArchivos = Archivo::count();

                        $nombre = $ordencompra->COD_DOCUMENTO_CTBLE . '-' . $file->getClientOriginalName();
                        /****************************************  COPIAR EL XML EN LA CARPETA COMPARTIDA  *********************************/
                        $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
                        $rutafile = $this->pathFiles . '\\comprobantes\\' . $prefijocarperta . '\\' . $ordencompra->NRO_DOCUMENTO;
                        //$nombrefilepdf   =      $ordencompra->COD_ORDEN.'-'.$file->getClientOriginalName();
                        $nombrefilepdf = $contadorArchivos . '-' . $this->limpiarTildes($file->getClientOriginalName());
                        $valor = $this->versicarpetanoexiste($rutafile);
                        $rutacompleta = $rutafile . '\\' . $nombrefilepdf;
                        copy($file->getRealPath(), $rutacompleta);
                        $path = $rutacompleta;

                        $nombreoriginal = $file->getClientOriginalName();
                        $info = new SplFileInfo($nombreoriginal);
                        $extension = $info->getExtension();

                        $dcontrol = new Archivo;
                        $dcontrol->ID_DOCUMENTO = $ordencompra->COD_DOCUMENTO_CTBLE;
                        $dcontrol->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                        $dcontrol->TIPO_ARCHIVO = 'OTROS_UC';
                        $dcontrol->NOMBRE_ARCHIVO = $nombrefilepdf;
                        $dcontrol->DESCRIPCION_ARCHIVO = 'OTROS CONTABILIDAD';
                        $dcontrol->URL_ARCHIVO = $path;
                        $dcontrol->SIZE = filesize($file);
                        $dcontrol->EXTENSION = $extension;
                        $dcontrol->ACTIVO = 1;
                        $dcontrol->FECHA_CREA = $this->fechaactual;
                        $dcontrol->USUARIO_CREA = Session::get('usuario')->id;
                        $dcontrol->save();
                        //dd($nombre);
                    }
                }


                $nro_cuenta_contable = $request['nro_cuenta_contable'];


                FeDocumento::where('ID_DOCUMENTO', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'COD_ESTADO' => 'ETM0000000000005',
                            'TXT_ESTADO' => 'APROBADOO',
                            'NRO_CUENTA' => $nro_cuenta_contable,

                            'ind_email_adm' => 0,
                            'fecha_pr' => $this->fechaactual,
                            'usuario_pr' => Session::get('usuario')->id
                        ]
                    );

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'APROBADO POR CONTABILIDAD';
                $documento->MENSAJE = '';
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'APROBADO POR CONTABILIDAD');
                //geolocalización


                //whatsaap para administracion
                $fedocumento_w = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $ordencompra = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $pedido_id)->first();

                //$ordencompra        =   CMPOrden::where('COD_ORDEN','=',$pedido_id)->first();

                $empresa = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR)->first();
                $mensaje = 'COMPROBANTE : ' . $fedocumento_w->ID_DOCUMENTO
                    . '%0D%0A' . 'EMPRESA : ' . $empresa->NOM_EMPR . '%0D%0A'
                    . 'PROVEEDOR : ' . $ordencompra->TXT_EMPR_EMISOR . '%0D%0A'
                    . 'ESTADO : ' . $fedocumento_w->TXT_ESTADO . '%0D%0A';



                $orden                      =   CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE','=',$pedido_id)->first();


                $conexionbd         = 'sqlsrv';
                if($orden->COD_CENTRO == 'CEN0000000000004'){ //rioja
                    $conexionbd         = 'sqlsrv_r';
                }else{
                    if($orden->COD_CENTRO == 'CEN0000000000006'){ //bellavista
                        $conexionbd         = 'sqlsrv_b';
                    }
                }

                DB::connection($conexionbd)->table('CMP.DOCUMENTO_CTBLE')
                ->where('COD_DOCUMENTO_CTBLE','=',$pedido_id)
                            ->update(
                                    [
                                        'IND_NOTIFICACION_CLIENTE'=>1
                                    ]);

                //enviar tablas de fe_documento y fe_detalledocuemto
                if($orden->COD_CENTRO == 'CEN0000000000004' || $orden->COD_CENTRO == 'CEN0000000000006'){ //rioja
                    //dd($conexionbd);
                    //FE_DOCUENTO
                    $referenciaAsocQuery = FeDocumento::select('ID_DOCUMENTO'
                                              ,'DOCUMENTO_ITEM'
                                              ,'RUC_PROVEEDOR'
                                              ,'RZ_PROVEEDOR'
                                              ,'TIPO_CLIENTE'
                                              ,'ID_CLIENTE'
                                              ,'NOMBRE_CLIENTE'
                                              ,'DIRECCION_CLIENTE'
                                              ,'NUM_DOC_VENTA'
                                              ,'SERIE'
                                              ,'NUMERO'
                                              ,'ID_TIPO_DOC'
                                              ,'FEC_VENTA'
                                              ,'FEC_VENCI_PAGO'
                                              ,'FORMA_PAGO'
                                              ,'FORMA_PAGO_DIAS'
                                              ,'MONEDA'
                                              ,'VALOR_TIPO_CAMBIO'
                                              ,'VALOR_IGV_ORIG'
                                              ,'VALOR_IGV_SOLES'
                                              ,'SUB_TOTAL_VENTA_ORIG'
                                              ,'SUB_TOTAL_VENTA_SOLES'
                                              ,'TOTAL_VENTA_ORIG'
                                              ,'TOTAL_VENTA_SOLES'
                                              ,'V_EXONERADO'
                                              ,'ESTADO'
                                              ,'NUM_DOC_ELECT'
                                              ,'ES_TRANS_GRATUITA'
                                              ,'DES_COM'
                                              ,'ES_ANULADO'
                                              ,'ENVIADO_EMAIL'
                                              ,'ENVIADO_EXTERNO'
                                              ,'NRO_ORDEN_COMP'
                                              ,'NUM_GUIA'
                                              ,'TIPO_DOC_REL'
                                              ,'CON_DETRACCION'
                                              ,'OBSERVACION'
                                              ,'HORA_EMISION'
                                              ,'ES_TURISTICO'
                                              ,'ES_EXONERADO'
                                              ,'GUIA_CLIENTE'
                                              ,'GLOSA_DETALE'
                                              ,'VALIDACION_SUNAT'
                                              ,'ID_MOTIVO_EMISION'
                                              ,'MOTIVO_EMISION'
                                              ,'MONTO_IMP_BOLSA'
                                              ,'MONTO_DETRACCION'
                                              ,'MONTO_RETENCION'
                                              ,'MONTO_NETO_PAGO'
                                              ,'DESCUENTO_I'
                                              ,'DESCUENTO'
                                              ,'IMPUESTO_2'
                                              ,'TIPO_DETRACCION'
                                              ,'PORC_DETRACCION'
                                              ,'MONTO_ANTICIPO'
                                              ,'COD_ESTADO'
                                              ,'TXT_ESTADO'
                                              ,'COD_EMPR'
                                              ,'TXT_EMPR'
                                              ,'COD_CONTACTO'
                                              ,'TXT_CONTACTO'
                                              ,'TXT_PROCEDENCIA'
                                              ,'ARCHIVO_XML'
                                              ,'ARCHIVO_CDR'
                                              ,'ARCHIVO_PDF'
                                              ,'success'
                                              ,'message'
                                              ,'estadoCp'
                                              ,'nestadoCp'
                                              ,'estadoRuc'
                                              ,'nestadoRuc'
                                              ,'condDomiRuc'
                                              ,'ncondDomiRuc'
                                              ,'CODIGO_CDR'
                                              ,'RESPUESTA_CDR'
                                              ,'ind_ruc'
                                              ,'ind_rz'
                                              ,'ind_moneda'
                                              ,'ind_total'
                                              ,'ind_cantidaditem'
                                              ,'ind_formapago'
                                              ,'ind_errototal'
                                              ,'dni_usuariocontacto'
                                              ,'usuario_pa'
                                              ,'usuario_uc'
                                              ,'usuario_ap'
                                              ,'usuario_pr'
                                              ,'usuario_ex'
                                              ,'mensaje_exuc'
                                              ,'mensaje_exap'
                                              ,'mensaje_exadm'
                                              ,'ind_email_uc'
                                              ,'ind_email_ap'
                                              ,'ind_email_adm'
                                              ,'ind_email_clap'
                                              ,'ind_email_ba'
                                              ,'ind_observacion'
                                              ,'area_observacion'
                                              ,'OPERACION'
                                              ,'PERCEPCION'
                                              ,'usuario_tes'
                                              ,'LOTE')
                        ->where('ID_DOCUMENTO', '=', $orden->COD_DOCUMENTO_CTBLE)
                        ->get();


                    //dd($referenciaAsocQuery);
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsert = $referenciaAsocQuery->toArray();
                    //dd($dataToInsert);

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DOCUMENTO')->insert($dataToInsert);

                    //FE_DETALLE_DOCUENTO
                    $referenciaAsocQueryd = FeDetalleDocumento::select('*')
                        ->where('ID_DOCUMENTO', '=', $orden->COD_DOCUMENTO_CTBLE)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInsertd = $referenciaAsocQueryd->toArray();

                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('FE_DETALLE_DOCUMENTO')->insert($dataToInsertd);

                    //CMPDocAsociarCompra
                    $referenciaAsocQueryac = CMPDocAsociarCompra::select('COD_ORDEN','COD_CATEGORIA_DOCUMENTO','NOM_CATEGORIA_DOCUMENTO','IND_OBLIGATORIO','TXT_FORMATO','TXT_ASIGNADO','COD_USUARIO_CREA_AUD','COD_ESTADO','TIP_DOC')
                        ->where('COD_ORDEN', '=', $idoc)
                        ->get();
                    // Convertir el resultado en un array para poder insertarlo más adelante
                    $dataToInserac = $referenciaAsocQueryac->toArray();
                    // Paso 2: Insertar los datos en la segunda base de datos
                    DB::connection($conexionbd)->table('CMP.DOC_ASOCIAR_COMPRA')->insert($dataToInserac);


                }





                DB::commit();
                Session::flash('operacion_id', 'PROVISION_GASTO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' APROBADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();

                Session::flash('operacion_id', 'PROVISION_GASTO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $ordencompra = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $idoc)->first();
            //lectura del cdr
            $prefijocarperta = $this->prefijo_empresa($fedocumento->COD_EMPR ?? Session::get('empresas')->COD_EMPR);
            $lecturacdr = $this->lectura_cdr_archivo($idoc, $this->pathFiles, $prefijocarperta, $ordencompra->NRO_DOCUMENTO_CLIENTE);

            $detalleordencompra = $this->con_lista_detalle_pg_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();
            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->get();

            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = $this->lista_archivos_total($idoc, $fedocumento->DOCUMENTO_ITEM);
            $archivospdf = $this->lista_archivos_total_pdf($idoc, $fedocumento->DOCUMENTO_ITEM);


            $archivosanulados = Archivo::where('ID_DOCUMENTO', '=', $idoc)->where('ACTIVO', '=', '0')->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();
            $codigo_sunat = 'N';


            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_GLOSA', '=', 'O')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            $archivosselect = Archivo::Join('CMP.CATEGORIA', 'TIPO_ARCHIVO', '=', 'COD_CATEGORIA')
                ->where('ID_DOCUMENTO', '=', $idoc)
                ->pluck('COD_CATEGORIA')
                ->toArray();

            $documentoscomprarepable = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->where('TXT_TIPO_REFERENCIA', '=', 'R')
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                //->whereNotIn('COD_CATEGORIA',$archivosselect)
                ->get();

            $comboreparable = array('ARCHIVO_VIRTUAL' => 'ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO' => 'ARCHIVO_FISICO', 'ARCHIVO_VIRTUAL_FISICO' => 'ARCHIVO_VIRTUAL_FISICO');

            $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();

            $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
            //$combo_empresa = $this->gn_combo_empresa_xcliprov('Seleccione Proveedor', '', 'P');
            $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

            $anio_defecto = date('Y', strtotime($fedocumento->FEC_VENTA));
            $mes_defecto = date('m', strtotime($fedocumento->FEC_VENTA));

            $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas')->COD_EMPR);
            $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
            $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas')->COD_EMPR);
            $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
            $periodo_defecto = isset($array_periodo_pc->COD_PERIODO) ? $array_periodo_pc->COD_PERIODO : '';

            $sel_tipo_descuento = '';
            $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

            $anio = $this->anio;
            $empresa = Session::get('empresas')->COD_EMPR;
            $cod_contable = $fedocumento->ID_DOCUMENTO;
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario')->id;

            $asiento_compra = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_COMPRAS_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );

            $respuesta = '';

            if (!empty($asiento_compra)) {
                $respuesta = $asiento_compra[0][0]['RESPUESTA'];
            }

            if (count($asiento_compra) <= 2) {
                array_push($asiento_compra, []);
            }

            //if ($respuesta === 'ASIENTO CORRECTO') {
            if (!empty($asiento_compra)) {

                $ind_reversion = 'R';

                $asiento_existe_reparable = WEBAsiento::from(DB::raw('WEB.asientos WITH (NOLOCK)'))
                    ->where('COD_ESTADO', 1)
                    ->where('TXT_REFERENCIA', $cod_contable)
                    ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                    ->where('TXT_GLOSA', 'NOT LIKE', '%REVERSION%')
                    ->where('TXT_GLOSA', 'LIKE', '%REPARABLE%')
                    ->where('TXT_TIPO_REFERENCIA', 'NOT LIKE', '%NAVASOFT%')
                    ->first();

                if ($asiento_existe_reparable) {
                    $asiento_reparable_reversion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':ind_reversion' => $ind_reversion,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_reparable_reversion = [[], [], []];
                }

                if ($fedocumento->MONTO_ANTICIPO_DESC > 0.0000) {
                    $asiento_deduccion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_DEDUCCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':igv' => $igv,
                            ':ind_recalcular' => $ind_recalcular,
                            ':centro_costo' => $centro_costo,
                            ':ind_igv' => $ind_igv,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_deduccion = [[], [], []];
                }

                if ($fedocumento->PERCEPCION > 0.0000) {
                    $asiento_percepcion = $this->ejecutarSP(
                        "EXEC [WEB].[GENERAR_ASIENTO_PERCEPCION_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @cod_usuario_registra = :usuario",
                        [
                            ':anio' => $anio,
                            ':empresa' => $empresa,
                            ':cod_contable' => $cod_contable,
                            ':ind_anulado' => $ind_anulado,
                            ':ind_recalcular' => $ind_recalcular,
                            ':usuario' => $usuario
                        ]
                    );
                } else {
                    $asiento_percepcion = [[], [], []];
                }
            }

            $ind_reversion = 'N';

            // Optimización: El asiento reparable se genera bajo demanda exclusivamente vía AJAX
            // cuando el usuario ingresa a la pestaña Reparable, ahorrando ~1.6s de ejecución síncrona y contención de tablas.
            $asiento_reparable = [[], [], []];
            //dd($asiento_compra, $asiento_reparable, $asiento_percepcion, $asiento_reparable_reversion, $asiento_deduccion);

            $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas')->COD_EMPR, $anio);
            $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

            $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas')->COD_EMPR, '6', $anio);
            $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

            $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

            $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

            $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

            $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

            $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
            $funciones = $this;

            $asiento_reparable = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_REPARABLE_FE_DOCUMENTO]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @ind_recalcular = :ind_recalcular,
                @ind_reversion = :ind_reversion,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':ind_recalcular' => $ind_recalcular,
                    ':ind_reversion' => $ind_reversion,
                    ':usuario' => $usuario
                ]
            );

            // Ajustar cuenta del gasto a 659303 (Gastos Sin Sustento) para Provisión de Gasto
            if (!empty($asiento_reparable[2])) {
                $cuenta_659303 = WEBCuentaContable::where('nro_cuenta', '659303')
                    ->where('empresa_id', Session::get('empresas')->COD_EMPR)
                    ->where('anio', $anio)
                    ->first();

                if ($cuenta_659303) {
                    foreach ($asiento_reparable[2] as &$mov) {
                        if (isset($mov['TXT_CUENTA_CONTABLE']) && strpos($mov['TXT_CUENTA_CONTABLE'], '6593') === 0) {
                            $mov['COD_CUENTA_CONTABLE'] = $cuenta_659303->id;
                            $mov['TXT_CUENTA_CONTABLE'] = $cuenta_659303->nro_cuenta;
                            $mov['TXT_GLOSA'] = $cuenta_659303->nombre;
                        }
                    }
                    unset($mov);
                }
            }

            $empresa_doc_fe = STDEmpresa::where('COD_EMPR', '=', $fedocumento->RUC_PROVEEDOR)->first();
            if (!$empresa_doc_fe && !empty($ordencompra->COD_EMPR_CLI)) {
                $empresa_doc_fe = STDEmpresa::where('COD_EMPR', '=', $ordencompra->COD_EMPR_CLI)->first();
            }

            $tipo_doc_fe = CMPCategoria::where('COD_CATEGORIA', '=', $fedocumento->COD_CATEGORIA_TIPO_DOCUMENTO)->first();
            if (!$tipo_doc_fe && !empty($fedocumento->ID_TIPO_DOC)) {
                $tipo_doc_fe = CMPCategoria::where('CODIGO_SUNAT', '=', $fedocumento->ID_TIPO_DOC)->where('TXT_GRUPO', '=', 'TIPO_DOCUMENTO')->first();
            }
            if (!$tipo_doc_fe && !empty($ordencompra->COD_CATEGORIA_TIPO_DOC)) {
                $tipo_doc_fe = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_DOC)->first();
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            return View::make('comprobante/aprobarconpg',
                [
                    'empresa_doc_fe' => $empresa_doc_fe,
                    'tipo_doc_fe' => $tipo_doc_fe,
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,

                    'detalleordencompra' => $detalleordencompra,
                    'archivospdf' => $archivospdf,

                    'trabajador' => $trabajador,
                    'documentoscompra' => $documentoscompra,
                    'totalarchivos' => $totalarchivos,

                    'documentoscomprarepable' => $documentoscomprarepable,
                    'comboreparable' => $comboreparable,

                    //NUEVO
                    'array_anio' => $combo_anio_pc,
                    'array_periodo' => $combo_periodo,

                    'defecto_anio' => $anio_defecto,
                    'defecto_periodo' => $periodo_defecto,
                    'combo_tipo_documento' => $combo_tipo_documento,
                    'combo_moneda_asiento' => $combo_moneda,
                    'combo_descuento' => $combo_descuento,
                    'combo_tipo_asiento' => $combo_tipo_asiento,

                    'combo_nivel_pc' => $combo_nivel_pc,
                    'combo_cuenta' => $combo_cuenta,
                    'combo_partida' => $combo_partida,
                    'combo_tipo_igv' => $combo_tipo_igv,
                    'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                    'combo_activo' => $combo_activo,

                    'asiento_compra' => $asiento_compra,
                    'asiento_reparable_reversion' => $asiento_reparable_reversion,
                    'asiento_deduccion' => $asiento_deduccion,
                    'asiento_percepcion' => $asiento_percepcion,
                    'asiento_reparable' => $asiento_reparable,
                    // NUEVO

                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'archivosanulados' => $archivosanulados,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                    'funciones' => $funciones,
                    'funcion' => $funciones,

                ]);


        }
    }


    public function buscarProveedor(Request $request)
    {
        $q = trim($request->get('busqueda', ''));

        if ($q === '') {
            return STDEmpresa::where('COD_ESTADO', '=', 1)
                ->where('IND_PROVEEDOR', '=', 1)
                ->select('COD_EMPR as id', 'NOM_EMPR as text')
                ->limit(50)
                ->get();
        }

        $query = STDEmpresa::where('COD_ESTADO', '=', 1)
            ->where('IND_PROVEEDOR', '=', 1);

        $words = array_values(array_filter(explode(' ', $q), function ($w) {
            return trim($w) !== '';
        }));

        $query->where(function ($sub) use ($q, $words) {
            // Coincidencia exacta o parcial de RUC / NRO_DOCUMENTO
            $sub->where('NRO_DOCUMENTO', 'like', "%{$q}%")
                ->orWhere('NOM_EMPR', 'like', "%{$q}%");

            // Si hay múltiples palabras (ej. nombres y apellidos invertidos), buscar que contenga todas las palabras
            if (count($words) > 1) {
                $sub->orWhere(function ($subWords) use ($words) {
                    foreach ($words as $w) {
                        $subWords->where('NOM_EMPR', 'like', "%{$w}%");
                    }
                });
            }
        });

        return $query->select('COD_EMPR as id', 'NOM_EMPR as text')
            ->limit(50)
            ->get();
    }

    public function actionAjaxComboPeriodoAnioEmpresa(Request $request)
    {
        $anio = $request['anio'];
//        dd($request);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
        $periodo_defecto = '';
        $funcion = $this;

        return View::make('general/combo/cperiodo',
            [
                'array_periodo' => $combo_periodo,
                'defecto_periodo' => $periodo_defecto,
                'ajax' => true,
            ]);
    }

    public function actionAjaxComboPeriodoAnioEmpresaReparable(Request $request)
    {
        $anio = $request['anio'];
//        dd($request);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas')->COD_EMPR, '', 'Seleccione periodo');
        $periodo_defecto = '';
        $funcion = $this;

        return View::make('general/combo/cperiodoreparable',
            [
                'array_periodo' => $combo_periodo,
                'defecto_periodo' => $periodo_defecto,
                'ajax' => true,
            ]);
    }

    public function actionAgregarObservacionContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivoob'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede observar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('agregar-observacion-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                foreach ($archivoob as $index => $item) {

                    $docu_asoci = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                        ->where('COD_CATEGORIA_DOCUMENTO', '=', $item)->first();


                    if (count($docu_asoci) > 0) {

                        Archivo::where('ID_DOCUMENTO', '=', $idoc)
                            ->where('ACTIVO', '=', '1')
                            ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                            ->where('TIPO_ARCHIVO', '=', $item)
                            ->update(
                                [
                                    'ACTIVO' => 0,
                                    'EXTENSION' => 'OBS',
                                    'FECHA_MOD' => $this->fechaactual,
                                    'USUARIO_MOD' => Session::get('usuario')->id
                                ]
                            );

                    } else {

                        $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                        $docasociar = new CMPDocAsociarCompra;
                        $docasociar->COD_ORDEN = $idoc;
                        $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                        $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                        $docasociar->IND_OBLIGATORIO = 0;
                        $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                        $docasociar->TXT_ASIGNADO = $categoria->TXT_ABREVIATURA;
                        $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                        $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $docasociar->COD_ESTADO = 1;
                        $docasociar->TIP_DOC = 'O';
                        $docasociar->save();

                    }


                }


                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD');
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ind_observacion' => 1,
                            'TXT_OBSERVADO' => 'OBSERVADO',
                            'area_observacion' => 'CONT'
                        ]
                    );


                DB::commit();
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' OBSERVADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $ordencompra_t = CMPOrden::where('COD_ORDEN', '=', $idoc)->first();

            $codigo_sunat = 'I';
            if ($ordencompra_t->IND_VARIAS_ENTREGAS == 0) {
                $codigo_sunat = 'N';
            }

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();
            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/observarcontabilidad',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionAgregarObservacionContabilidadReparable($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante Reparable');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD REPARABLE';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD REPARABLE');
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'IND_OBSERVACION_REPARABLE' => 1
                        ]
                    );
                $docasociados = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                    ->whereIn('TXT_ASIGNADO', ['ARCHIVO_VIRTUAL', 'ARCHIVO_FISICO'])
                    ->first();

                //dd($ordencompra);

                Archivo::where('ID_DOCUMENTO', $ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM', '=', $linea)->where('TIPO_ARCHIVO', '=', $docasociados->COD_CATEGORIA_DOCUMENTO)
                    ->update(
                        [
                            'ACTIVO' => '0'
                        ]
                    );

                //LE LLEGA AL USUARIO DE CONTACTO
                // $trabajador         =   STDTrabajador::where('NRO_DOCUMENTO','=',$fedocumento->dni_usuariocontacto)
                //                         ->where('TXT_TELEFONO','<>','')
                //                         ->first();

                // $empresa            =   STDEmpresa::where('COD_EMPR','=',$ordencompra->COD_EMPR)->first();
                // $mensaje            =   'COMPROBANTE OBSERVADO REPARABLE: '.$fedocumento->ID_DOCUMENTO
                //                         .'%0D%0A'.'EMPRESA : '.$empresa->NOM_EMPR.'%0D%0A'
                //                         .'PROVEEDOR : '.$ordencompra->TXT_EMPR_CLIENTE.'%0D%0A'
                //                         .'ESTADO : '.$fedocumento->TXT_ESTADO.'%0D%0A'
                //                         .'MENSAJE : '.$descripcion.'%0D%0A';

                // //dd($trabajador);
                // if(1==0){
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }else{
                //     if(count($trabajador)>0){
                //         $this->insertar_whatsaap('51'.$trabajador->TXT_TELEFONO,$trabajador->TXT_NOMBRES,$mensaje,'');
                //     }
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }

                DB::commit();
                return Redirect::to('/gestion-de-comprobantes-reparable/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' OBSERVADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                return Redirect::to('gestion-de-comprobantes-reparable/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        }

    }


    public function actionAgregarExtornoContratoContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Extorno Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcionextorno'];

                //GUARDAR LA REFENCIA ORIGINAL DEL EXTORNO
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'TXT_REFERENCIA' => $idoc
                        ]
                    );
                //GUARDAR EN EL HISTORIAL QUE SE EXTORNO UN VEZ
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO EXTORNADO';
                $documento->MENSAJE = $descripcion;
                $documento->save();


                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO EXTORNADO');
                //geolocalización


                //ANULAR TODA LA OPERACION
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X',
                            'COD_ESTADO' => 'ETM0000000000006',
                            'TXT_ESTADO' => 'RECHAZADO',
                            'ind_observacion' => 0
                        ]
                    );
                FeDetalleDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                FeDocumentoHistorial::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                FeFormaPago::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                Archivo::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                $this->anular_asiento_sic(Session::get('empresas')->COD_EMPR,$idoc,Session::get('usuario')->id,'1901-01-01');

                //LE LLEGA AL USUARIO DE CONTACTO
                // $trabajador         =   STDTrabajador::where('NRO_DOCUMENTO','=',$fedocumento->dni_usuariocontacto)->first();
                // $empresa            =   STDEmpresa::where('COD_EMPR','=',$ordencompra->COD_EMPR)->first();
                // $mensaje            =   'COMPROBANTE REPARABLE: '.$fedocumento->ID_DOCUMENTO
                //                         .'%0D%0A'.'EMPRESA : '.$empresa->NOM_EMPR.'%0D%0A'
                //                         .'PROVEEDOR : '.$ordencompra->TXT_EMPR_CLIENTE.'%0D%0A'
                //                         .'ESTADO : '.$fedocumento->TXT_ESTADO.'%0D%0A'
                //                         .'MENSAJE : '.$descripcion.'%0D%0A';
                // //dd($trabajador);
                // if(1==0){
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }else{
                //     $this->insertar_whatsaap('51'.$trabajador->TXT_TELEFONO,$trabajador->TXT_NOMBRES,$mensaje,'');
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }

                DB::commit();
                Session::flash('operacion_id', 'CONTRATO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' EXTORNADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'CONTRATO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }
        }
    }

    public function actionAgregarExtornoNotaCreditoContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_nota_credito_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Extorno Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcionextorno'];

                //GUARDAR LA REFENCIA ORIGINAL DEL EXTORNO
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'TXT_REFERENCIA' => $idoc
                        ]
                    );
                //GUARDAR EN EL HISTORIAL QUE SE EXTORNO UN VEZ
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO EXTORNADO';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO EXTORNADO');
                //geolocalización


                //ANULAR TODA LA OPERACION
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X',
                            'COD_ESTADO' => 'ETM0000000000006',
                            'TXT_ESTADO' => 'RECHAZADO',
                            'ind_observacion' => 0
                        ]
                    );
                FeDetalleDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                FeDocumentoHistorial::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                FeFormaPago::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                Archivo::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                $this->anular_asiento_sic(Session::get('empresas')->COD_EMPR,$idoc,Session::get('usuario')->id,'1901-01-01');
                //LE LLEGA AL USUARIO DE CONTACTO
                // $trabajador         =   STDTrabajador::where('NRO_DOCUMENTO','=',$fedocumento->dni_usuariocontacto)->first();
                // $empresa            =   STDEmpresa::where('COD_EMPR','=',$ordencompra->COD_EMPR)->first();
                // $mensaje            =   'COMPROBANTE REPARABLE: '.$fedocumento->ID_DOCUMENTO
                //                         .'%0D%0A'.'EMPRESA : '.$empresa->NOM_EMPR.'%0D%0A'
                //                         .'PROVEEDOR : '.$ordencompra->TXT_EMPR_CLIENTE.'%0D%0A'
                //                         .'ESTADO : '.$fedocumento->TXT_ESTADO.'%0D%0A'
                //                         .'MENSAJE : '.$descripcion.'%0D%0A';
                // //dd($trabajador);
                // if(1==0){
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }else{
                //     $this->insertar_whatsaap('51'.$trabajador->TXT_TELEFONO,$trabajador->TXT_NOMBRES,$mensaje,'');
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }

                DB::commit();
                Session::flash('operacion_id', 'NOTA_CREDITO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' EXTORNADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'NOTA_CREDITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }
        }
    }

    public function actionAgregarExtornoNotaDebitoContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_nota_debito_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Extorno Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcionextorno'];

                //GUARDAR LA REFENCIA ORIGINAL DEL EXTORNO
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'TXT_REFERENCIA' => $idoc
                        ]
                    );
                //GUARDAR EN EL HISTORIAL QUE SE EXTORNO UN VEZ
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO EXTORNADO';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO EXTORNADO');
                //geolocalización


                //ANULAR TODA LA OPERACION
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X',
                            'COD_ESTADO' => 'ETM0000000000006',
                            'TXT_ESTADO' => 'RECHAZADO',
                            'ind_observacion' => 0
                        ]
                    );
                FeDetalleDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                FeDocumentoHistorial::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                FeFormaPago::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                Archivo::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                $this->anular_asiento_sic(Session::get('empresas')->COD_EMPR,$idoc,Session::get('usuario')->id,'1901-01-01');
                //LE LLEGA AL USUARIO DE CONTACTO
                // $trabajador         =   STDTrabajador::where('NRO_DOCUMENTO','=',$fedocumento->dni_usuariocontacto)->first();
                // $empresa            =   STDEmpresa::where('COD_EMPR','=',$ordencompra->COD_EMPR)->first();
                // $mensaje            =   'COMPROBANTE REPARABLE: '.$fedocumento->ID_DOCUMENTO
                //                         .'%0D%0A'.'EMPRESA : '.$empresa->NOM_EMPR.'%0D%0A'
                //                         .'PROVEEDOR : '.$ordencompra->TXT_EMPR_CLIENTE.'%0D%0A'
                //                         .'ESTADO : '.$fedocumento->TXT_ESTADO.'%0D%0A'
                //                         .'MENSAJE : '.$descripcion.'%0D%0A';
                // //dd($trabajador);
                // if(1==0){
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }else{
                //     $this->insertar_whatsaap('51'.$trabajador->TXT_TELEFONO,$trabajador->TXT_NOMBRES,$mensaje,'');
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }

                DB::commit();
                Session::flash('operacion_id', 'NOTA_DEBITO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' EXTORNADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'NOTA_DEBITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }
        }
    }

    public function actionAgregarExtornoPGContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_pg_idoc($idoc);
        $detalleordencompra = $this->con_lista_detalle_pg_comprobante_idoc($idoc);


        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Extorno Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcionextorno'];

                //GUARDAR LA REFENCIA ORIGINAL DEL EXTORNO
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'TXT_REFERENCIA' => $idoc
                        ]
                    );
                //GUARDAR EN EL HISTORIAL QUE SE EXTORNO UN VEZ
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO EXTORNADO';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO EXTORNADO');
                //geolocalización


                //ANULAR TODA LA OPERACION
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X',
                            'COD_ESTADO' => 'ETM0000000000006',
                            'TXT_ESTADO' => 'RECHAZADO',
                            'ind_observacion' => 0
                        ]
                    );
                FeDetalleDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                FeDocumentoHistorial::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                FeFormaPago::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                Archivo::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );


                DB::commit();
                Session::flash('operacion_id', 'PROVISION_GASTO');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' EXTORNADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'PROVISION_GASTO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }
        }
    }

    public function actionAgregarExtornoEstibaContabilidad($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Extorno Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                $descripcion = $request['descripcionextorno'];

                //GUARDAR LA REFENCIA ORIGINAL DEL EXTORNO
                FeDocumento::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'TXT_REFERENCIA' => $idoc
                        ]
                    );
                //GUARDAR EN EL HISTORIAL QUE SE EXTORNO UN VEZ
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO EXTORNADO';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO EXTORNADO');
                //geolocalización


                //ANULAR TODA LA OPERACION
                FeDocumento::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X',
                            'COD_ESTADO' => 'ETM0000000000006',
                            'TXT_ESTADO' => 'RECHAZADO',
                            'ind_observacion' => 0
                        ]
                    );
                FeDetalleDocumento::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                FeDocumentoHistorial::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                FeFormaPago::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                Archivo::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                FeRefAsoc::where('LOTE', '=', $idoc)
                    ->update(
                        [
                            'FECHA_MOD' => $this->fechaactual,
                            'USUARIO_MOD' => Session::get('usuario')->id,
                            'COD_ESTADO' => '0'
                        ]);
                $this->anular_asiento_sic(Session::get('empresas')->COD_EMPR,$idoc,Session::get('usuario')->id,'1901-01-01');
                DB::commit();
                Session::flash('operacion_id', $request['operacion_id']);
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $idoc . ' EXTORNADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', $request['operacion_id']);

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }
        }
    }

    public function actionAgregarExtornoContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Extornar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcionextorno'];
                $ordencompra_t = CMPOrden::where('COD_ORDEN', '=', $idoc)->first();

                // if($ordencompra_t->IND_MATERIAL_SERVICIO=='M'){
                //     DB::rollback();
                //     return Redirect::back()->with('errorurl', 'El comprobante no puede ser extornado porque tiene una Orden de Ingreso Ejecutada');
                // }

                //cambiar de estado aprobado la orden
                if ($ordencompra_t->IND_MATERIAL_SERVICIO == 'M') {
                    $ordencompra_t->COD_CATEGORIA_ESTADO_ORDEN = 'EOR0000000000016';
                    $ordencompra_t->TXT_CATEGORIA_ESTADO_ORDEN = 'APROBADO';
                    $ordencompra_t->save();
                }

                //dd($ordencompra_t->IND_MATERIAL_SERVICIO);
                //GUARDAR LA REFENCIA ORIGINAL DEL EXTORNO
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'TXT_REFERENCIA' => $idoc
                        ]
                    );
                //GUARDAR EN EL HISTORIAL QUE SE EXTORNO UN VEZ
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO EXTORNADO';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO EXTORNADO');
                //geolocalización


                //ANULAR TODA LA OPERACION
                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X',
                            'COD_ESTADO' => 'ETM0000000000006',
                            'TXT_ESTADO' => 'RECHAZADO',
                            'ind_observacion' => 0
                        ]
                    );
                FeDetalleDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                FeDocumentoHistorial::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                FeFormaPago::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );
                Archivo::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ID_DOCUMENTO' => $idoc . 'X'
                        ]
                    );

                $this->anular_asiento_sic(Session::get('empresas')->COD_EMPR,$idoc,Session::get('usuario')->id,'1901-01-01');

                /*
                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS
                                                            @FECHA_INICIO = ?,
                                                            @FECHA_FIN = ?,
                                                            @COD_EMPRESA = ?,
                                                            @EMITIDA = ?');

                $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
                $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
                $stmt->bindParam(3, $cod_empresa, PDO::PARAM_STR);
                $stmt->bindParam(4, $emitido, PDO::PARAM_STR);
                $stmt->execute();*/

                //LE LLEGA AL USUARIO DE CONTACTO
                // $trabajador         =   STDTrabajador::where('NRO_DOCUMENTO','=',$fedocumento->dni_usuariocontacto)->first();
                // $empresa            =   STDEmpresa::where('COD_EMPR','=',$ordencompra->COD_EMPR)->first();
                // $mensaje            =   'COMPROBANTE REPARABLE: '.$fedocumento->ID_DOCUMENTO
                //                         .'%0D%0A'.'EMPRESA : '.$empresa->NOM_EMPR.'%0D%0A'
                //                         .'PROVEEDOR : '.$ordencompra->TXT_EMPR_CLIENTE.'%0D%0A'
                //                         .'ESTADO : '.$fedocumento->TXT_ESTADO.'%0D%0A'
                //                         .'MENSAJE : '.$descripcion.'%0D%0A';
                // if(1==0){
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }else{
                //     $this->insertar_whatsaap('51'.$trabajador->TXT_TELEFONO,$trabajador->TXT_NOMBRES,$mensaje,'');
                //     $this->insertar_whatsaap('51979820173','JORGE FRANCELLI',$mensaje,'');
                // }

                DB::commit();
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' EXTORNADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }
        }

    }


    public function actionAgregarReparableContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Reparar Comprobante');

        if ($_POST) {

            $asiento_cabecera_reparable = json_decode($request['asiento_cabecera_reparable'], true);
            $asiento_detalle_reparable = json_decode($request['asiento_detalle_reparable'], true);

            $anio_asiento = $request->input('anio_asiento_reparable');
            $periodo_asiento = $request->input('periodo_asiento_reparable');
            $moneda_asiento = $request->input('moneda_asiento_reparable');
            $tipo_cambio_asiento = $request->input('tipo_cambio_asiento_reparable');
            $empresa_asiento = $request->input('empresa_asiento_reparable');
            $fecha_asiento = $request->input('fecha_asiento_reparable');
            $tipo_documento_asiento = $request->input('tipo_documento_asiento_reparable');
            $serie_asiento = $request->input('serie_asiento_reparable');
            $numero_asiento = $request->input('numero_asiento_reparable');
            $tipo_documento_ref = $request->input('tipo_documento_ref_reparable');
            $serie_ref_asiento = $request->input('serie_ref_asiento_reparable');
            $numero_ref_asiento = $request->input('numero_ref_asiento_reparable');
            $glosa_asiento = $request->input('glosa_asiento_reparable');

            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();
            $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();

            if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
            }

            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $empresa_asiento)->first();
            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_asiento)->first();
            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_ref)->first();

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivore = $request['archivore'];
                $reparable = $request['reparable'];
                $archivofi = $request['archivofi'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta observado no se puede reparar');
                }

                if ($fedocumento->IND_REPARABLE == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta reparado no se puede reparar');
                }


                if (count($archivore) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                $modohibrido = '';
                $reparable_ori = $reparable;
                if ($reparable == 'ARCHIVO_VIRTUAL_FISICO') {
                    $reparable = 'ARCHIVO_VIRTUAL';
                }

                foreach ($archivore as $index => $item) {

                    $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                    $tipo_doc = $categoria->CODIGO_SUNAT;
                    if ($reparable_ori == 'ARCHIVO_VIRTUAL_FISICO') {
                        $tipo_doc = 'F';
                        $modohibrido = 'ARCHIVO_FISICO';
                    }
                    $docasociar = new CMPDocAsociarCompra;
                    $docasociar->COD_ORDEN = $idoc;
                    $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                    $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                    $docasociar->IND_OBLIGATORIO = 0;
                    $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                    $docasociar->TXT_ASIGNADO = $reparable;
                    $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                    $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                    $docasociar->COD_ESTADO = 1;
                    $docasociar->TIP_DOC = $tipo_doc;
                    $docasociar->save();
                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO ' . $reparable;
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO ' . $reparable);
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'MODO_REPARABLE' => $reparable,
                            'TXT_REPARABLE' => 'REPARABLE',
                            'MODO_REPARABLE_HIBRIDO' => $modohibrido
                        ]
                    );

                //GENERACION ASIENTOS
                if (count($asiento_cabecera_reparable) > 0 and count($asiento_detalle_reparable) > 0) {
                    $cod_tipo_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_TIPO_ASIENTO'];
                    $des_tipo_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_TIPO_ASIENTO'];
                    $cod_estado_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_ESTADO_ASIENTO'];
                    $des_estado_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_ESTADO_ASIENTO'];

                    $codAsientoCompra = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        Session::get('empresas')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo_asiento,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_asiento,
                        $glosa_asiento,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $moneda_asiento_aux->COD_CATEGORIA,
                        $moneda_asiento_aux->NOM_CATEGORIA,
                        $tipo_cambio_asiento,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        $asiento_cabecera_reparable[0]['COD_ASIENTO_MODELO'],
                        $asiento_cabecera_reparable[0]['TXT_TIPO_REFERENCIA'],
                        $asiento_cabecera_reparable[0]['TXT_REFERENCIA'],
                        1,
                        Session::get('usuario')->id,
                        '',
                        '',
                        $empresa_doc_asiento_aux->COD_EMPR,
                        $empresa_doc_asiento_aux->NOM_EMPR,
                        $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                        $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                        $serie_asiento,
                        $numero_asiento,
                        $this->fechaactual,
                        '',
                        0.0000,
                        0.0000,
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                        $serie_ref_asiento,
                        $numero_ref_asiento,
                        $fecha_asiento,
                        0,
                        $moneda_asiento_conversion_aux->COD_CATEGORIA,
                        $moneda_asiento_conversion_aux->NOM_CATEGORIA
                    );
                    if (empty($codAsientoCompra) || trim($codAsientoCompra) === '') {
                        throw new \Exception('Error al generar la cabecera del asiento reparable. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                    }

                    if (!empty($codAsientoCompra)) {

                        $contador = 0;

                        foreach ($asiento_detalle_reparable as $asiento_detalle_compra_item) {
                            if (((int)$asiento_detalle_compra_item['COD_ESTADO']) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsientoCompra,
                                    'cuenta' => $asiento_detalle_compra_item['COD_CUENTA_CONTABLE'],
                                    'txtCuenta' => $asiento_detalle_compra_item['TXT_CUENTA_CONTABLE'],
                                    'glosa' => $asiento_detalle_compra_item['TXT_GLOSA'],
                                    'debeMN' => $asiento_detalle_compra_item['CAN_DEBE_MN'],
                                    'haberMN' => $asiento_detalle_compra_item['CAN_HABER_MN'],
                                    'debeME' => $asiento_detalle_compra_item['CAN_DEBE_ME'],
                                    'haberME' => $asiento_detalle_compra_item['CAN_HABER_ME'],
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $asiento_detalle_compra_item['COD_ESTADO'],
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'],
                                    'codOrdenRef' => $asiento_detalle_compra_item['COD_ORDEN_REF'],
                                    'indProducto' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'] !== '' ? 1 : 0,
                                    'codProducto' => $asiento_detalle_compra_item['COD_PRODUCTO'],
                                    'txtNombreProducto' => $asiento_detalle_compra_item['TXT_NOMBRE_PRODUCTO'],
                                    'codLote' => $asiento_detalle_compra_item['COD_LOTE'],
                                    'nroLineaProducto' => $asiento_detalle_compra_item['NRO_LINEA_PRODUCTO'],
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsientoCompra, $anio_asiento);
                    }
                }

                DB::commit();
                return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' REPARABLE CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }
        } else {

            $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $ordencompra_t = CMPOrden::where('COD_ORDEN', '=', $idoc)->first();

            $codigo_sunat = 'I';
            if ($ordencompra_t->IND_VARIAS_ENTREGAS == 0) {
                $codigo_sunat = 'N';
            }

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();
            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/observarcontabilidad',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionAgregarObservacionContabilidadContrato($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivoob'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede observar');
                }


                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('agregar-observacion-contabilidad-contrato/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                foreach ($archivoob as $index => $item) {

                    $docu_asoci = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                        ->where('COD_CATEGORIA_DOCUMENTO', '=', $item)->first();
                    if (count($docu_asoci) > 0) {

                        Archivo::where('ID_DOCUMENTO', '=', $idoc)
                            ->where('ACTIVO', '=', '1')
                            ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                            ->where('TIPO_ARCHIVO', '=', $item)
                            ->update(
                                [
                                    'ACTIVO' => 0,
                                    'EXTENSION' => 'OBS',
                                    'FECHA_MOD' => $this->fechaactual,
                                    'USUARIO_MOD' => Session::get('usuario')->id
                                ]
                            );

                    } else {

                        $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                        $docasociar = new CMPDocAsociarCompra;
                        $docasociar->COD_ORDEN = $idoc;
                        $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                        $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                        $docasociar->IND_OBLIGATORIO = 0;
                        $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                        $docasociar->TXT_ASIGNADO = $categoria->TXT_ABREVIATURA;
                        $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                        $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $docasociar->COD_ESTADO = 1;
                        $docasociar->TIP_DOC = 'O';
                        $docasociar->save();

                    }


                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD');
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ind_observacion' => 1,
                            'TXT_OBSERVADO' => 'OBSERVADO',
                            'area_observacion' => 'CONT'
                        ]
                    );


                DB::commit();
                Session::flash('operacion_id', 'CONTRATO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' OBSERVADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'CONTRATO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/observarcontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionAgregarObservacionContabilidadNotaCredito($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_nota_credito_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivoob'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede observar');
                }


                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('agregar-observacion-contabilidad-contrato/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                foreach ($archivoob as $index => $item) {

                    $docu_asoci = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                        ->where('COD_CATEGORIA_DOCUMENTO', '=', $item)->first();
                    if (count($docu_asoci) > 0) {

                        Archivo::where('ID_DOCUMENTO', '=', $idoc)
                            ->where('ACTIVO', '=', '1')
                            ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                            ->where('TIPO_ARCHIVO', '=', $item)
                            ->update(
                                [
                                    'ACTIVO' => 0,
                                    'EXTENSION' => 'OBS',
                                    'FECHA_MOD' => $this->fechaactual,
                                    'USUARIO_MOD' => Session::get('usuario')->id
                                ]
                            );

                    } else {

                        $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                        $docasociar = new CMPDocAsociarCompra;
                        $docasociar->COD_ORDEN = $idoc;
                        $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                        $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                        $docasociar->IND_OBLIGATORIO = 0;
                        $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                        $docasociar->TXT_ASIGNADO = $categoria->TXT_ABREVIATURA;
                        $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                        $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $docasociar->COD_ESTADO = 1;
                        $docasociar->TIP_DOC = 'O';
                        $docasociar->save();

                    }


                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();
                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD');
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ind_observacion' => 1,
                            'TXT_OBSERVADO' => 'OBSERVADO',
                            'area_observacion' => 'CONT'
                        ]
                    );

                DB::commit();
                Session::flash('operacion_id', 'NOTA_CREDITO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' OBSERVADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'NOTA_CREDITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/observarcontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionAgregarObservacionContabilidadNotaDebito($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_nota_debito_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivoob'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede observar');
                }


                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('agregar-observacion-contabilidad-contrato/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                foreach ($archivoob as $index => $item) {

                    $docu_asoci = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                        ->where('COD_CATEGORIA_DOCUMENTO', '=', $item)->first();
                    if (count($docu_asoci) > 0) {

                        Archivo::where('ID_DOCUMENTO', '=', $idoc)
                            ->where('ACTIVO', '=', '1')
                            ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                            ->where('TIPO_ARCHIVO', '=', $item)
                            ->update(
                                [
                                    'ACTIVO' => 0,
                                    'EXTENSION' => 'OBS',
                                    'FECHA_MOD' => $this->fechaactual,
                                    'USUARIO_MOD' => Session::get('usuario')->id
                                ]
                            );

                    } else {

                        $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                        $docasociar = new CMPDocAsociarCompra;
                        $docasociar->COD_ORDEN = $idoc;
                        $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                        $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                        $docasociar->IND_OBLIGATORIO = 0;
                        $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                        $docasociar->TXT_ASIGNADO = $categoria->TXT_ABREVIATURA;
                        $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                        $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $docasociar->COD_ESTADO = 1;
                        $docasociar->TIP_DOC = 'O';
                        $docasociar->save();

                    }


                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD');
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ind_observacion' => 1,
                            'TXT_OBSERVADO' => 'OBSERVADO',
                            'area_observacion' => 'CONT'
                        ]
                    );

                DB::commit();
                Session::flash('operacion_id', 'NOTA_DEBITO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' OBSERVADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'NOTA_DEBITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_producto_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/observarcontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }


    public function actionAgregarObservacionContabilidadPG($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_pg_idoc($idoc);
        $detalleordencompra = $this->con_lista_detalle_pg_comprobante_idoc($idoc);

        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivoob'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede observar');
                }


                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad-pg/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                foreach ($archivoob as $index => $item) {

                    $docu_asoci = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                        ->where('COD_CATEGORIA_DOCUMENTO', '=', $item)->first();
                    if (count($docu_asoci) > 0) {

                        Archivo::where('ID_DOCUMENTO', '=', $idoc)
                            ->where('ACTIVO', '=', '1')
                            ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                            ->where('TIPO_ARCHIVO', '=', $item)
                            ->update(
                                [
                                    'ACTIVO' => 0,
                                    'EXTENSION' => 'OBS',
                                    'FECHA_MOD' => $this->fechaactual,
                                    'USUARIO_MOD' => Session::get('usuario')->id
                                ]
                            );

                    } else {

                        $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                        $docasociar = new CMPDocAsociarCompra;
                        $docasociar->COD_ORDEN = $idoc;
                        $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                        $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                        $docasociar->IND_OBLIGATORIO = 0;
                        $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                        $docasociar->TXT_ASIGNADO = $categoria->TXT_ABREVIATURA;
                        $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                        $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $docasociar->COD_ESTADO = 1;
                        $docasociar->TIP_DOC = 'O';
                        $docasociar->save();

                    }


                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD');
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'ind_observacion' => 1,
                            'TXT_OBSERVADO' => 'OBSERVADO',
                            'area_observacion' => 'CONT'
                        ]
                    );

                DB::commit();
                Session::flash('operacion_id', 'PROVISION_GASTO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' OBSERVADO CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'PROVISION_GASTO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        }


    }


    public function actionAgregarObservacionContabilidadEstiba($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivoob'];
                $operacion_id = $request['operacion_id'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento esta observado no se puede observar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('agregar-observacion-contabilidad-estiba/' . $idopcion . '/' . $lote)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                foreach ($archivoob as $index => $item) {
                    $docu_asoci = CMPDocAsociarCompra::where('COD_ORDEN', '=', $idoc)->where('COD_ESTADO', '=', 1)
                        ->where('COD_CATEGORIA_DOCUMENTO', '=', $item)->first();
                    if (count($docu_asoci) > 0) {

                        Archivo::where('ID_DOCUMENTO', '=', $idoc)
                            ->where('ACTIVO', '=', '1')
                            ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                            ->where('TIPO_ARCHIVO', '=', $item)
                            ->update(
                                [
                                    'ACTIVO' => 0,
                                    'EXTENSION' => 'OBS',
                                    'FECHA_MOD' => $this->fechaactual,
                                    'USUARIO_MOD' => Session::get('usuario')->id
                                ]
                            );

                    } else {

                        $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                        $docasociar = new CMPDocAsociarCompra;
                        $docasociar->COD_ORDEN = $idoc;
                        $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                        $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                        $docasociar->IND_OBLIGATORIO = 0;
                        $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                        $docasociar->TXT_ASIGNADO = $categoria->TXT_ABREVIATURA;
                        $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                        $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $docasociar->COD_ESTADO = 1;
                        $docasociar->TIP_DOC = 'O';
                        $docasociar->save();

                    }
                }
                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'OBSERVADO POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'OBSERVADO POR CONTABILIDAD');
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'ind_observacion' => 1,
                            'TXT_OBSERVADO' => 'OBSERVADO',
                            'area_observacion' => 'CONT'
                        ]
                    );

                DB::commit();
                Session::flash('operacion_id', $request['operacion_id']);
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $lote . ' OBSERVADO CON EXITO');


            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', $request['operacion_id']);

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->whereNotIn('COD_CATEGORIA', ['DCC0000000000003', 'DCC0000000000004'])
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/observarcontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,
                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionAgregarReparableContabilidadEstibaDIC($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->get();
        View::share('titulo', 'Reparar Comprobante');

        if ($_POST) {

            $asiento_cabecera_reparable = json_decode($request['asiento_cabecera_reparable'], true);
            $asiento_detalle_reparable = json_decode($request['asiento_detalle_reparable'], true);

            $anio_asiento = $request->input('anio_asiento_reparable');
            $periodo_asiento = $request->input('periodo_asiento_reparable');
            $moneda_asiento = $request->input('moneda_asiento_reparable');
            $tipo_cambio_asiento = $request->input('tipo_cambio_asiento_reparable');
            $empresa_asiento = $request->input('empresa_asiento_reparable');
            $fecha_asiento = $request->input('fecha_asiento_reparable');
            $tipo_documento_asiento = $request->input('tipo_documento_asiento_reparable');
            $serie_asiento = $request->input('serie_asiento_reparable');
            $numero_asiento = $request->input('numero_asiento_reparable');
            $tipo_documento_ref = $request->input('tipo_documento_ref_reparable');
            $serie_ref_asiento = $request->input('serie_ref_asiento_reparable');
            $numero_ref_asiento = $request->input('numero_ref_asiento_reparable');
            $glosa_asiento = $request->input('glosa_asiento_reparable');

            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();
            $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();

            if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
            }

            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $empresa_asiento)->first();
            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_asiento)->first();
            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_ref)->first();

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivore'];
                $reparable = $request['reparable'];

                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta observado no se puede reparar');
                }

                if ($fedocumento->IND_REPARABLE == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta reparado no se puede reparar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $lote)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                foreach ($archivoob as $index => $item) {
                    //dd($item);
                    $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                    $docasociar = new CMPDocAsociarCompra;
                    $docasociar->COD_ORDEN = $idoc;
                    $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                    $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                    $docasociar->IND_OBLIGATORIO = 0;
                    $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                    $docasociar->TXT_ASIGNADO = $reparable;
                    $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                    $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                    $docasociar->COD_ESTADO = 1;
                    $docasociar->TIP_DOC = $categoria->CODIGO_SUNAT;
                    $docasociar->save();
                }
                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO ' . $reparable;
                $documento->MENSAJE = $descripcion;
                $documento->save();
                FeDocumento::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'MODO_REPARABLE' => $reparable,
                            'TXT_REPARABLE' => 'REPARABLE'
                        ]
                    );

                //GENERACION ASIENTOS
                if (count($asiento_cabecera_reparable) > 0 and count($asiento_detalle_reparable) > 0) {
                    $cod_tipo_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_TIPO_ASIENTO'];
                    $des_tipo_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_TIPO_ASIENTO'];
                    $cod_estado_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_ESTADO_ASIENTO'];
                    $des_estado_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_ESTADO_ASIENTO'];

                    $codAsientoCompra = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        Session::get('empresas')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo_asiento,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_asiento,
                        $glosa_asiento,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $moneda_asiento_aux->COD_CATEGORIA,
                        $moneda_asiento_aux->NOM_CATEGORIA,
                        $tipo_cambio_asiento,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        $asiento_cabecera_reparable[0]['COD_ASIENTO_MODELO'],
                        $asiento_cabecera_reparable[0]['TXT_TIPO_REFERENCIA'],
                        $asiento_cabecera_reparable[0]['TXT_REFERENCIA'],
                        1,
                        Session::get('usuario')->id,
                        '',
                        '',
                        $empresa_doc_asiento_aux->COD_EMPR,
                        $empresa_doc_asiento_aux->NOM_EMPR,
                        $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                        $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                        $serie_asiento,
                        $numero_asiento,
                        $this->fechaactual,
                        '',
                        0.0000,
                        0.0000,
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                        $serie_ref_asiento,
                        $numero_ref_asiento,
                        $fecha_asiento,
                        0,
                        $moneda_asiento_conversion_aux->COD_CATEGORIA,
                        $moneda_asiento_conversion_aux->NOM_CATEGORIA
                    );
                    if (empty($codAsientoCompra) || trim($codAsientoCompra) === '') {
                        throw new \Exception('Error al generar la cabecera del asiento reparable. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                    }

                    if (!empty($codAsientoCompra)) {

                        $contador = 0;

                        foreach ($asiento_detalle_reparable as $asiento_detalle_compra_item) {
                            if (((int)$asiento_detalle_compra_item['COD_ESTADO']) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsientoCompra,
                                    'cuenta' => $asiento_detalle_compra_item['COD_CUENTA_CONTABLE'],
                                    'txtCuenta' => $asiento_detalle_compra_item['TXT_CUENTA_CONTABLE'],
                                    'glosa' => $asiento_detalle_compra_item['TXT_GLOSA'],
                                    'debeMN' => $asiento_detalle_compra_item['CAN_DEBE_MN'],
                                    'haberMN' => $asiento_detalle_compra_item['CAN_HABER_MN'],
                                    'debeME' => $asiento_detalle_compra_item['CAN_DEBE_ME'],
                                    'haberME' => $asiento_detalle_compra_item['CAN_HABER_ME'],
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $asiento_detalle_compra_item['COD_ESTADO'],
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'],
                                    'codOrdenRef' => $asiento_detalle_compra_item['COD_ORDEN_REF'],
                                    'indProducto' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'] !== '' ? 1 : 0,
                                    'codProducto' => $asiento_detalle_compra_item['COD_PRODUCTO'],
                                    'txtNombreProducto' => $asiento_detalle_compra_item['TXT_NOMBRE_PRODUCTO'],
                                    'codLote' => $asiento_detalle_compra_item['COD_LOTE'],
                                    'nroLineaProducto' => $asiento_detalle_compra_item['NRO_LINEA_PRODUCTO'],
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsientoCompra, $anio_asiento);
                    }
                }

                DB::commit();
                Session::flash('operacion_id', 'DOCUMENTO_INTERNO_COMPRA');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $idoc . ' REPARABLE CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'DOCUMENTO_INTERNO_COMPRA');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/reparablecontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }


    public function actionAgregarReparableContabilidadEstiba($idopcion, $lote, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $lote;
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->get();
        View::share('titulo', 'Reparar Comprobante');

        if ($_POST) {

            $asiento_cabecera_reparable = json_decode($request['asiento_cabecera_reparable'], true);
            $asiento_detalle_reparable = json_decode($request['asiento_detalle_reparable'], true);

            $anio_asiento = $request->input('anio_asiento_reparable');
            $periodo_asiento = $request->input('periodo_asiento_reparable');
            $moneda_asiento = $request->input('moneda_asiento_reparable');
            $tipo_cambio_asiento = $request->input('tipo_cambio_asiento_reparable');
            $empresa_asiento = $request->input('empresa_asiento_reparable');
            $fecha_asiento = $request->input('fecha_asiento_reparable');
            $tipo_documento_asiento = $request->input('tipo_documento_asiento_reparable');
            $serie_asiento = $request->input('serie_asiento_reparable');
            $numero_asiento = $request->input('numero_asiento_reparable');
            $tipo_documento_ref = $request->input('tipo_documento_ref_reparable');
            $serie_ref_asiento = $request->input('serie_ref_asiento_reparable');
            $numero_ref_asiento = $request->input('numero_ref_asiento_reparable');
            $glosa_asiento = $request->input('glosa_asiento_reparable');

            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();
            $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();

            if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
            }

            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $empresa_asiento)->first();
//            $tipo_doc_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $tipo_documento_asiento)->first();
//            $tipo_doc_ref_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $tipo_documento_ref)->first();
            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_asiento)->first();
            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_ref)->first();

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivore'];
                $reparable = $request['reparable'];
                $archivofi = $request['archivofi'];

                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta observado no se puede reparar');
                }

                if ($fedocumento->IND_REPARABLE == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta reparado no se puede reparar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $lote)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                $modohibrido = '';
                $reparable_ori = $reparable;
                if ($reparable == 'ARCHIVO_VIRTUAL_FISICO') {
                    $reparable = 'ARCHIVO_VIRTUAL';
                }

                foreach ($archivoob as $index => $item) {
                    $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                    $tipo_doc = $categoria->CODIGO_SUNAT;
                    if ($reparable_ori == 'ARCHIVO_VIRTUAL_FISICO') {
                        $tipo_doc = 'F';
                        $modohibrido = 'ARCHIVO_FISICO';
                    }

                    $docasociar = new CMPDocAsociarCompra;
                    $docasociar->COD_ORDEN = $idoc;
                    $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                    $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                    $docasociar->IND_OBLIGATORIO = 0;
                    $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                    $docasociar->TXT_ASIGNADO = $reparable;
                    $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                    $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                    $docasociar->COD_ESTADO = 1;
                    $docasociar->TIP_DOC = $tipo_doc;
                    $docasociar->save();
                }


                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO ' . $reparable;
                $documento->MENSAJE = $descripcion;
                $documento->save();


                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO ' . $reparable);
                //geolocalización


                FeDocumento::where('ID_DOCUMENTO', $idoc)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'MODO_REPARABLE' => $reparable,
                            'TXT_REPARABLE' => 'REPARABLE',
                            'MODO_REPARABLE_HIBRIDO' => $modohibrido
                        ]
                    );


                //GENERACION ASIENTOS
                if (count($asiento_cabecera_reparable) > 0 and count($asiento_detalle_reparable) > 0) {
//                DD($asiento_cabecera_compra[0]['COD_CATEGORIA_TIPO_ASIENTO']);
                    $cod_tipo_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_TIPO_ASIENTO'];
                    $des_tipo_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_TIPO_ASIENTO'];
                    $cod_estado_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_ESTADO_ASIENTO'];
                    $des_estado_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_ESTADO_ASIENTO'];

                    $codAsientoCompra = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        Session::get('empresas')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo_asiento,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_asiento,
                        $glosa_asiento,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $moneda_asiento_aux->COD_CATEGORIA,
                        $moneda_asiento_aux->NOM_CATEGORIA,
                        $tipo_cambio_asiento,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        $asiento_cabecera_reparable[0]['COD_ASIENTO_MODELO'],
                        $asiento_cabecera_reparable[0]['TXT_TIPO_REFERENCIA'],
                        $asiento_cabecera_reparable[0]['TXT_REFERENCIA'],
                        1,
                        Session::get('usuario')->id,
                        '',
                        '',
                        $empresa_doc_asiento_aux->COD_EMPR,
                        $empresa_doc_asiento_aux->NOM_EMPR,
                        $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                        $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                        $serie_asiento,
                        $numero_asiento,
                        $this->fechaactual,
                        '',
                        0.0000,
                        0.0000,
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                        $serie_ref_asiento,
                        $numero_ref_asiento,
                        $fecha_asiento,
                        0,
                        $moneda_asiento_conversion_aux->COD_CATEGORIA,
                        $moneda_asiento_conversion_aux->NOM_CATEGORIA
                    );
                    if (empty($codAsientoCompra) || trim($codAsientoCompra) === '') {
                        throw new \Exception('Error al generar la cabecera del asiento reparable. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                    }

                    if (!empty($codAsientoCompra)) {

                        $contador = 0;

                        foreach ($asiento_detalle_reparable as $asiento_detalle_compra_item) {
                            if (((int)$asiento_detalle_compra_item['COD_ESTADO']) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsientoCompra,
                                    'cuenta' => $asiento_detalle_compra_item['COD_CUENTA_CONTABLE'],
                                    'txtCuenta' => $asiento_detalle_compra_item['TXT_CUENTA_CONTABLE'],
                                    'glosa' => $asiento_detalle_compra_item['TXT_GLOSA'],
                                    'debeMN' => $asiento_detalle_compra_item['CAN_DEBE_MN'],
                                    'haberMN' => $asiento_detalle_compra_item['CAN_HABER_MN'],
                                    'debeME' => $asiento_detalle_compra_item['CAN_DEBE_ME'],
                                    'haberME' => $asiento_detalle_compra_item['CAN_HABER_ME'],
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $asiento_detalle_compra_item['COD_ESTADO'],
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'],
                                    'codOrdenRef' => $asiento_detalle_compra_item['COD_ORDEN_REF'],
                                    'indProducto' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'] !== '' ? 1 : 0,
                                    'codProducto' => $asiento_detalle_compra_item['COD_PRODUCTO'],
                                    'txtNombreProducto' => $asiento_detalle_compra_item['TXT_NOMBRE_PRODUCTO'],
                                    'codLote' => $asiento_detalle_compra_item['COD_LOTE'],
                                    'nroLineaProducto' => $asiento_detalle_compra_item['NRO_LINEA_PRODUCTO'],
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsientoCompra, $anio_asiento);
                    }
                }

                DB::commit();
                Session::flash('operacion_id', 'ESTIBA');
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $idoc . ' REPARABLE CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'CONTRATO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/reparablecontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionAgregarReparableContabilidadContrato($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Observar Comprobante');

        if ($_POST) {

            $asiento_cabecera_reparable = json_decode($request['asiento_cabecera_reparable'], true);
            $asiento_detalle_reparable = json_decode($request['asiento_detalle_reparable'], true);

            $anio_asiento = $request->input('anio_asiento_reparable');
            $periodo_asiento = $request->input('periodo_asiento_reparable');
            $moneda_asiento = $request->input('moneda_asiento_reparable');
            $tipo_cambio_asiento = $request->input('tipo_cambio_asiento_reparable');
            $empresa_asiento = $request->input('empresa_asiento_reparable');
            $fecha_asiento = $request->input('fecha_asiento_reparable');
            $tipo_documento_asiento = $request->input('tipo_documento_asiento_reparable');
            $serie_asiento = $request->input('serie_asiento_reparable');
            $numero_asiento = $request->input('numero_asiento_reparable');
            $tipo_documento_ref = $request->input('tipo_documento_ref_reparable');
            $serie_ref_asiento = $request->input('serie_ref_asiento_reparable');
            $numero_ref_asiento = $request->input('numero_ref_asiento_reparable');
            $glosa_asiento = $request->input('glosa_asiento_reparable');

            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();
            $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();

            if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
            }

            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $empresa_asiento)->first();
            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_asiento)->first();
            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_ref)->first();

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivore'];
                $reparable = $request['reparable'];
                $archivofi = $request['archivofi'];

                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta observado no se puede reparar');
                }

                if ($fedocumento->IND_REPARABLE == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta reparado no se puede reparar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                $modohibrido = '';
                $reparable_ori = $reparable;
                if ($reparable == 'ARCHIVO_VIRTUAL_FISICO') {
                    $reparable = 'ARCHIVO_VIRTUAL';
                }

                foreach ($archivoob as $index => $item) {
                    $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                    $tipo_doc = $categoria->CODIGO_SUNAT;
                    if ($reparable_ori == 'ARCHIVO_VIRTUAL_FISICO') {
                        $tipo_doc = 'F';
                        $modohibrido = 'ARCHIVO_FISICO';
                    }

                    $docasociar = new CMPDocAsociarCompra;
                    $docasociar->COD_ORDEN = $idoc;
                    $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                    $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                    $docasociar->IND_OBLIGATORIO = 0;
                    $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                    $docasociar->TXT_ASIGNADO = $reparable;
                    $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                    $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                    $docasociar->COD_ESTADO = 1;
                    $docasociar->TIP_DOC = $tipo_doc;
                    $docasociar->save();
                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO ' . $reparable;
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO ' . $reparable);

                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'MODO_REPARABLE' => $reparable,
                            'TXT_REPARABLE' => 'REPARABLE',
                            'MODO_REPARABLE_HIBRIDO' => $modohibrido
                        ]
                    );


                //GENERACION ASIENTOS
                if (count($asiento_cabecera_reparable) > 0 and count($asiento_detalle_reparable) > 0) {

                    $cod_tipo_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_TIPO_ASIENTO'];
                    $des_tipo_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_TIPO_ASIENTO'];
                    $cod_estado_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_ESTADO_ASIENTO'];
                    $des_estado_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_ESTADO_ASIENTO'];

                    $codAsientoCompra = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        Session::get('empresas')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo_asiento,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_asiento,
                        $glosa_asiento,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $moneda_asiento_aux->COD_CATEGORIA,
                        $moneda_asiento_aux->NOM_CATEGORIA,
                        $tipo_cambio_asiento,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        $asiento_cabecera_reparable[0]['COD_ASIENTO_MODELO'],
                        $asiento_cabecera_reparable[0]['TXT_TIPO_REFERENCIA'],
                        $asiento_cabecera_reparable[0]['TXT_REFERENCIA'],
                        1,
                        Session::get('usuario')->id,
                        '',
                        '',
                        $empresa_doc_asiento_aux->COD_EMPR,
                        $empresa_doc_asiento_aux->NOM_EMPR,
                        $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                        $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                        $serie_asiento,
                        $numero_asiento,
                        $this->fechaactual,
                        '',
                        0.0000,
                        0.0000,
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                        $serie_ref_asiento,
                        $numero_ref_asiento,
                        $fecha_asiento,
                        0,
                        $moneda_asiento_conversion_aux->COD_CATEGORIA,
                        $moneda_asiento_conversion_aux->NOM_CATEGORIA
                    );
                    if (empty($codAsientoCompra) || trim($codAsientoCompra) === '') {
                        throw new \Exception('Error al generar la cabecera del asiento reparable. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                    }

                    if (!empty($codAsientoCompra)) {

                        $contador = 0;

                        foreach ($asiento_detalle_reparable as $asiento_detalle_compra_item) {
                            if (((int)$asiento_detalle_compra_item['COD_ESTADO']) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsientoCompra,
                                    'cuenta' => $asiento_detalle_compra_item['COD_CUENTA_CONTABLE'],
                                    'txtCuenta' => $asiento_detalle_compra_item['TXT_CUENTA_CONTABLE'],
                                    'glosa' => $asiento_detalle_compra_item['TXT_GLOSA'],
                                    'debeMN' => $asiento_detalle_compra_item['CAN_DEBE_MN'],
                                    'haberMN' => $asiento_detalle_compra_item['CAN_HABER_MN'],
                                    'debeME' => $asiento_detalle_compra_item['CAN_DEBE_ME'],
                                    'haberME' => $asiento_detalle_compra_item['CAN_HABER_ME'],
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $asiento_detalle_compra_item['COD_ESTADO'],
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'],
                                    'codOrdenRef' => $asiento_detalle_compra_item['COD_ORDEN_REF'],
                                    'indProducto' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'] !== '' ? 1 : 0,
                                    'codProducto' => $asiento_detalle_compra_item['COD_PRODUCTO'],
                                    'txtNombreProducto' => $asiento_detalle_compra_item['TXT_NOMBRE_PRODUCTO'],
                                    'codLote' => $asiento_detalle_compra_item['COD_LOTE'],
                                    'nroLineaProducto' => $asiento_detalle_compra_item['NRO_LINEA_PRODUCTO'],
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsientoCompra, $anio_asiento);
                    }
                }

                DB::commit();
                Session::flash('operacion_id', 'CONTRATO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_DOCUMENTO_CTBLE . ' REPARABLE CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'CONTRATO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $codigo_sunat = 'N';

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->where('CODIGO_SUNAT', '=', $codigo_sunat)
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_DOCUMENTO_CTBLE)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            return View::make('comprobante/reparablecontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }


    public function actionAgregarReparableContabilidadPg($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Reparable Comprobante');

        if ($_POST) {

            $asiento_cabecera_reparable = json_decode($request['asiento_cabecera_reparable'], true);
            $asiento_detalle_reparable = json_decode($request['asiento_detalle_reparable'], true);

            $anio_asiento = $request->input('anio_asiento_reparable');
            $periodo_asiento = $request->input('periodo_asiento_reparable');
            $moneda_asiento = $request->input('moneda_asiento_reparable');
            $tipo_cambio_asiento = $request->input('tipo_cambio_asiento_reparable');
            $empresa_asiento = $request->input('empresa_asiento_reparable');
            $fecha_asiento = $request->input('fecha_asiento_reparable');
            $tipo_documento_asiento = $request->input('tipo_documento_asiento_reparable');
            $serie_asiento = $request->input('serie_asiento_reparable');
            $numero_asiento = $request->input('numero_asiento_reparable');
            $tipo_documento_ref = $request->input('tipo_documento_ref_reparable');
            $serie_ref_asiento = $request->input('serie_ref_asiento_reparable');
            $numero_ref_asiento = $request->input('numero_ref_asiento_reparable');
            $glosa_asiento = $request->input('glosa_asiento_reparable');

            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();
            $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();

            if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
            }

            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $empresa_asiento)->first();
            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_asiento)->first();
            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_ref)->first();

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivore'];
                $reparable = $request['reparable'];
                $archivofi = $request['archivofi'];

                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta observado no se puede reparar');
                }

                if ($fedocumento->IND_REPARABLE == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta reparado no se puede reparar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                $modohibrido = '';
                $reparable_ori = $reparable;
                if ($reparable == 'ARCHIVO_VIRTUAL_FISICO') {
                    $reparable = 'ARCHIVO_VIRTUAL';
                }

                foreach ($archivoob as $index => $item) {
                    $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                    $tipo_doc = $categoria->CODIGO_SUNAT;
                    if ($reparable_ori == 'ARCHIVO_VIRTUAL_FISICO') {
                        $tipo_doc = 'F';
                        $modohibrido = 'ARCHIVO_FISICO';
                    }

                    $docasociar = new CMPDocAsociarCompra;
                    $docasociar->COD_ORDEN = $idoc;
                    $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                    $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                    $docasociar->IND_OBLIGATORIO = 0;
                    $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                    $docasociar->TXT_ASIGNADO = $reparable;
                    $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                    $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                    $docasociar->COD_ESTADO = 1;
                    $docasociar->TIP_DOC = $tipo_doc;
                    $docasociar->save();
                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO ' . $reparable;
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO ' . $reparable);

                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'MODO_REPARABLE' => $reparable,
                            'TXT_REPARABLE' => 'REPARABLE',
                            'MODO_REPARABLE_HIBRIDO' => $modohibrido
                        ]
                    );

                //GENERACION ASIENTOS
                if (count($asiento_cabecera_reparable) > 0 and count($asiento_detalle_reparable) > 0) {
                    $cod_tipo_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_TIPO_ASIENTO'];
                    $des_tipo_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_TIPO_ASIENTO'];
                    $cod_estado_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_ESTADO_ASIENTO'];
                    $des_estado_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_ESTADO_ASIENTO'];

                    $codAsientoCompra = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        Session::get('empresas')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo_asiento,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_asiento,
                        $glosa_asiento,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $moneda_asiento_aux->COD_CATEGORIA,
                        $moneda_asiento_aux->NOM_CATEGORIA,
                        $tipo_cambio_asiento,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        $asiento_cabecera_reparable[0]['COD_ASIENTO_MODELO'],
                        $asiento_cabecera_reparable[0]['TXT_TIPO_REFERENCIA'],
                        $asiento_cabecera_reparable[0]['TXT_REFERENCIA'],
                        1,
                        Session::get('usuario')->id,
                        '',
                        '',
                        $empresa_doc_asiento_aux->COD_EMPR,
                        $empresa_doc_asiento_aux->NOM_EMPR,
                        $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                        $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                        $serie_asiento,
                        $numero_asiento,
                        $this->fechaactual,
                        '',
                        0.0000,
                        0.0000,
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                        $serie_ref_asiento,
                        $numero_ref_asiento,
                        $fecha_asiento,
                        0,
                        $moneda_asiento_conversion_aux->COD_CATEGORIA,
                        $moneda_asiento_conversion_aux->NOM_CATEGORIA
                    );
                    if (empty($codAsientoCompra) || trim($codAsientoCompra) === '') {
                        throw new \Exception('Error al generar la cabecera del asiento reparable. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                    }

                    if (!empty($codAsientoCompra)) {

                        $contador = 0;

                        foreach ($asiento_detalle_reparable as $asiento_detalle_compra_item) {
                            if (((int)$asiento_detalle_compra_item['COD_ESTADO']) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsientoCompra,
                                    'cuenta' => $asiento_detalle_compra_item['COD_CUENTA_CONTABLE'],
                                    'txtCuenta' => $asiento_detalle_compra_item['TXT_CUENTA_CONTABLE'],
                                    'glosa' => $asiento_detalle_compra_item['TXT_GLOSA'],
                                    'debeMN' => $asiento_detalle_compra_item['CAN_DEBE_MN'],
                                    'haberMN' => $asiento_detalle_compra_item['CAN_HABER_MN'],
                                    'debeME' => $asiento_detalle_compra_item['CAN_DEBE_ME'],
                                    'haberME' => $asiento_detalle_compra_item['CAN_HABER_ME'],
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $asiento_detalle_compra_item['COD_ESTADO'],
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'],
                                    'codOrdenRef' => $asiento_detalle_compra_item['COD_ORDEN_REF'],
                                    'indProducto' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'] !== '' ? 1 : 0,
                                    'codProducto' => $asiento_detalle_compra_item['COD_PRODUCTO'],
                                    'txtNombreProducto' => $asiento_detalle_compra_item['TXT_NOMBRE_PRODUCTO'],
                                    'codLote' => $asiento_detalle_compra_item['COD_LOTE'],
                                    'nroLineaProducto' => $asiento_detalle_compra_item['NRO_LINEA_PRODUCTO'],
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsientoCompra, $anio_asiento);
                    }
                }

                DB::commit();
                Session::flash('operacion_id', 'PROVISION_GASTO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $fedocumento->ID_DOCUMENTO . ' REPARABLE CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'PROVISION_GASTO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        }
    }

    public function actionAgregarReparableContabilidadNC($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Reparable Comprobante');

        if ($_POST) {

            $asiento_cabecera_reparable = json_decode($request['asiento_cabecera_reparable'], true);
            $asiento_detalle_reparable = json_decode($request['asiento_detalle_reparable'], true);

            $anio_asiento = $request->input('anio_asiento_reparable');
            $periodo_asiento = $request->input('periodo_asiento_reparable');
            $moneda_asiento = $request->input('moneda_asiento_reparable');
            $tipo_cambio_asiento = $request->input('tipo_cambio_asiento_reparable');
            $empresa_asiento = $request->input('empresa_asiento_reparable');
            $fecha_asiento = $request->input('fecha_asiento_reparable');
            $tipo_documento_asiento = $request->input('tipo_documento_asiento_reparable');
            $serie_asiento = $request->input('serie_asiento_reparable');
            $numero_asiento = $request->input('numero_asiento_reparable');
            $tipo_documento_ref = $request->input('tipo_documento_ref_reparable');
            $serie_ref_asiento = $request->input('serie_ref_asiento_reparable');
            $numero_ref_asiento = $request->input('numero_ref_asiento_reparable');
            $glosa_asiento = $request->input('glosa_asiento_reparable');

            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();
            $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();

            if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
            }

            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $empresa_asiento)->first();
            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_asiento)->first();
            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_ref)->first();

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivore'];
                $reparable = $request['reparable'];
                $archivofi = $request['archivofi'];


                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta observado no se puede reparar');
                }

                if ($fedocumento->IND_REPARABLE == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta reparado no se puede reparar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                $modohibrido = '';
                $reparable_ori = $reparable;
                if ($reparable == 'ARCHIVO_VIRTUAL_FISICO') {
                    $reparable = 'ARCHIVO_VIRTUAL';
                }

                foreach ($archivoob as $index => $item) {
                    $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                    $tipo_doc = $categoria->CODIGO_SUNAT;
                    if ($reparable_ori == 'ARCHIVO_VIRTUAL_FISICO') {
                        $tipo_doc = 'F';
                        $modohibrido = 'ARCHIVO_FISICO';
                    }

                    $docasociar = new CMPDocAsociarCompra;
                    $docasociar->COD_ORDEN = $idoc;
                    $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                    $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                    $docasociar->IND_OBLIGATORIO = 0;
                    $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                    $docasociar->TXT_ASIGNADO = $reparable;
                    $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                    $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                    $docasociar->COD_ESTADO = 1;
                    $docasociar->TIP_DOC = $tipo_doc;
                    $docasociar->save();
                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO ' . $reparable;
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO ' . $reparable);

                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'MODO_REPARABLE' => $reparable,
                            'TXT_REPARABLE' => 'REPARABLE',
                            'MODO_REPARABLE_HIBRIDO' => $modohibrido
                        ]
                    );

                //GENERACION ASIENTOS
                if (count($asiento_cabecera_reparable) > 0 and count($asiento_detalle_reparable) > 0) {
                    $cod_tipo_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_TIPO_ASIENTO'];
                    $des_tipo_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_TIPO_ASIENTO'];
                    $cod_estado_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_ESTADO_ASIENTO'];
                    $des_estado_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_ESTADO_ASIENTO'];

                    $codAsientoCompra = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        Session::get('empresas')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo_asiento,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_asiento,
                        $glosa_asiento,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $moneda_asiento_aux->COD_CATEGORIA,
                        $moneda_asiento_aux->NOM_CATEGORIA,
                        $tipo_cambio_asiento,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        $asiento_cabecera_reparable[0]['COD_ASIENTO_MODELO'],
                        $asiento_cabecera_reparable[0]['TXT_TIPO_REFERENCIA'],
                        $asiento_cabecera_reparable[0]['TXT_REFERENCIA'],
                        1,
                        Session::get('usuario')->id,
                        '',
                        '',
                        $empresa_doc_asiento_aux->COD_EMPR,
                        $empresa_doc_asiento_aux->NOM_EMPR,
                        $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                        $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                        $serie_asiento,
                        $numero_asiento,
                        $this->fechaactual,
                        '',
                        0.0000,
                        0.0000,
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                        $serie_ref_asiento,
                        $numero_ref_asiento,
                        $fecha_asiento,
                        0,
                        $moneda_asiento_conversion_aux->COD_CATEGORIA,
                        $moneda_asiento_conversion_aux->NOM_CATEGORIA
                    );
                    if (empty($codAsientoCompra) || trim($codAsientoCompra) === '') {
                        throw new \Exception('Error al generar la cabecera del asiento reparable. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                    }

                    if (!empty($codAsientoCompra)) {

                        $contador = 0;

                        foreach ($asiento_detalle_reparable as $asiento_detalle_compra_item) {
                            if (((int)$asiento_detalle_compra_item['COD_ESTADO']) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsientoCompra,
                                    'cuenta' => $asiento_detalle_compra_item['COD_CUENTA_CONTABLE'],
                                    'txtCuenta' => $asiento_detalle_compra_item['TXT_CUENTA_CONTABLE'],
                                    'glosa' => $asiento_detalle_compra_item['TXT_GLOSA'],
                                    'debeMN' => $asiento_detalle_compra_item['CAN_DEBE_MN'],
                                    'haberMN' => $asiento_detalle_compra_item['CAN_HABER_MN'],
                                    'debeME' => $asiento_detalle_compra_item['CAN_DEBE_ME'],
                                    'haberME' => $asiento_detalle_compra_item['CAN_HABER_ME'],
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $asiento_detalle_compra_item['COD_ESTADO'],
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'],
                                    'codOrdenRef' => $asiento_detalle_compra_item['COD_ORDEN_REF'],
                                    'indProducto' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'] !== '' ? 1 : 0,
                                    'codProducto' => $asiento_detalle_compra_item['COD_PRODUCTO'],
                                    'txtNombreProducto' => $asiento_detalle_compra_item['TXT_NOMBRE_PRODUCTO'],
                                    'codLote' => $asiento_detalle_compra_item['COD_LOTE'],
                                    'nroLineaProducto' => $asiento_detalle_compra_item['NRO_LINEA_PRODUCTO'],
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsientoCompra, $anio_asiento);
                    }
                }

                DB::commit();
                Session::flash('operacion_id', 'NOTA_CREDITO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $fedocumento->ID_DOCUMENTO . ' REPARABLE CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'NOTA_CREDITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        }
    }

    public function actionAgregarReparableContabilidadND($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Reparable Comprobante');

        if ($_POST) {

            $asiento_cabecera_reparable = json_decode($request['asiento_cabecera_reparable'], true);
            $asiento_detalle_reparable = json_decode($request['asiento_detalle_reparable'], true);

            $anio_asiento = $request->input('anio_asiento_reparable');
            $periodo_asiento = $request->input('periodo_asiento_reparable');
            $moneda_asiento = $request->input('moneda_asiento_reparable');
            $tipo_cambio_asiento = $request->input('tipo_cambio_asiento_reparable');
            $empresa_asiento = $request->input('empresa_asiento_reparable');
            $fecha_asiento = $request->input('fecha_asiento_reparable');
            $tipo_documento_asiento = $request->input('tipo_documento_asiento_reparable');
            $serie_asiento = $request->input('serie_asiento_reparable');
            $numero_asiento = $request->input('numero_asiento_reparable');
            $tipo_documento_ref = $request->input('tipo_documento_ref_reparable');
            $serie_ref_asiento = $request->input('serie_ref_asiento_reparable');
            $numero_ref_asiento = $request->input('numero_ref_asiento_reparable');
            $glosa_asiento = $request->input('glosa_asiento_reparable');

            $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();
            $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $moneda_asiento)->first();

            if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
            }

            $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $empresa_asiento)->first();
            $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_asiento)->first();
            $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $tipo_documento_ref)->first();

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];
                $archivoob = $request['archivore'];
                $reparable = $request['reparable'];
                $archivofi = $request['archivofi'];

                if ($fedocumento->ind_observacion == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta observado no se puede reparar');
                }

                if ($fedocumento->IND_REPARABLE == 1) {
                    DB::rollback();
                    return Redirect::back()->with('errorurl', 'El documento ya esta reparado no se puede reparar');
                }

                if (count($archivoob) <= 0) {
                    DB::rollback();
                    return Redirect::to('aprobar-comprobante-contabilidad/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', 'Tiene que seleccionar almenos un item');
                }


                $modohibrido = '';
                $reparable_ori = $reparable;
                if ($reparable == 'ARCHIVO_VIRTUAL_FISICO') {
                    $reparable = 'ARCHIVO_VIRTUAL';
                }

                foreach ($archivoob as $index => $item) {
                    $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item)->first();
                    $tipo_doc = $categoria->CODIGO_SUNAT;
                    if ($reparable_ori == 'ARCHIVO_VIRTUAL_FISICO') {
                        $tipo_doc = 'F';
                        $modohibrido = 'ARCHIVO_FISICO';
                    }

                    $docasociar = new CMPDocAsociarCompra;
                    $docasociar->COD_ORDEN = $idoc;
                    $docasociar->COD_CATEGORIA_DOCUMENTO = $categoria->COD_CATEGORIA;
                    $docasociar->NOM_CATEGORIA_DOCUMENTO = $categoria->NOM_CATEGORIA;
                    $docasociar->IND_OBLIGATORIO = 0;
                    $docasociar->TXT_FORMATO = $categoria->COD_CTBLE;
                    $docasociar->TXT_ASIGNADO = $reparable;
                    $docasociar->COD_USUARIO_CREA_AUD = Session::get('usuario')->id;
                    $docasociar->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                    $docasociar->COD_ESTADO = 1;
                    $docasociar->TIP_DOC = $tipo_doc;
                    $docasociar->save();
                }

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'DOCUMENTO ' . $reparable;
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'DOCUMENTO ' . $reparable);

                FeDocumento::where('ID_DOCUMENTO', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)
                    ->update(
                        [
                            'IND_REPARABLE' => 1,
                            'MODO_REPARABLE' => $reparable,
                            'TXT_REPARABLE' => 'REPARABLE',
                            'MODO_REPARABLE_HIBRIDO' => $modohibrido
                        ]
                    );

                //GENERACION ASIENTOS
                if (count($asiento_cabecera_reparable) > 0 and count($asiento_detalle_reparable) > 0) {
                    $cod_tipo_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_TIPO_ASIENTO'];
                    $des_tipo_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_TIPO_ASIENTO'];
                    $cod_estado_asiento = $asiento_cabecera_reparable[0]['COD_CATEGORIA_ESTADO_ASIENTO'];
                    $des_estado_asiento = $asiento_cabecera_reparable[0]['TXT_CATEGORIA_ESTADO_ASIENTO'];

                    $codAsientoCompra = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        Session::get('empresas')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo_asiento,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_asiento,
                        $glosa_asiento,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $moneda_asiento_aux->COD_CATEGORIA,
                        $moneda_asiento_aux->NOM_CATEGORIA,
                        $tipo_cambio_asiento,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        $asiento_cabecera_reparable[0]['COD_ASIENTO_MODELO'],
                        $asiento_cabecera_reparable[0]['TXT_TIPO_REFERENCIA'],
                        $asiento_cabecera_reparable[0]['TXT_REFERENCIA'],
                        1,
                        Session::get('usuario')->id,
                        '',
                        '',
                        $empresa_doc_asiento_aux->COD_EMPR,
                        $empresa_doc_asiento_aux->NOM_EMPR,
                        $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                        $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                        $serie_asiento,
                        $numero_asiento,
                        $this->fechaactual,
                        '',
                        0.0000,
                        0.0000,
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                        isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                        $serie_ref_asiento,
                        $numero_ref_asiento,
                        $fecha_asiento,
                        0,
                        $moneda_asiento_conversion_aux->COD_CATEGORIA,
                        $moneda_asiento_conversion_aux->NOM_CATEGORIA
                    );
                    if (empty($codAsientoCompra) || trim($codAsientoCompra) === '') {
                        throw new \Exception('Error al generar la cabecera del asiento reparable. Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                    }

                    if (!empty($codAsientoCompra)) {

                        $contador = 0;

                        foreach ($asiento_detalle_reparable as $asiento_detalle_compra_item) {
                            if (((int)$asiento_detalle_compra_item['COD_ESTADO']) === 1) {
                                $contador++;

                                $params = array(
                                    'op' => 'I',
                                    'empresa' => Session::get('empresas')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsientoCompra,
                                    'cuenta' => $asiento_detalle_compra_item['COD_CUENTA_CONTABLE'],
                                    'txtCuenta' => $asiento_detalle_compra_item['TXT_CUENTA_CONTABLE'],
                                    'glosa' => $asiento_detalle_compra_item['TXT_GLOSA'],
                                    'debeMN' => $asiento_detalle_compra_item['CAN_DEBE_MN'],
                                    'haberMN' => $asiento_detalle_compra_item['CAN_HABER_MN'],
                                    'debeME' => $asiento_detalle_compra_item['CAN_DEBE_ME'],
                                    'haberME' => $asiento_detalle_compra_item['CAN_HABER_ME'],
                                    'linea' => $contador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => '',
                                    'txtReferencia' => '',
                                    'codEstado' => $asiento_detalle_compra_item['COD_ESTADO'],
                                    'codUsuario' => Session::get('usuario')->id,
                                    'codDocCtableRef' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'],
                                    'codOrdenRef' => $asiento_detalle_compra_item['COD_ORDEN_REF'],
                                    'indProducto' => $asiento_detalle_compra_item['COD_DOC_CTBLE_REF'] !== '' ? 1 : 0,
                                    'codProducto' => $asiento_detalle_compra_item['COD_PRODUCTO'],
                                    'txtNombreProducto' => $asiento_detalle_compra_item['TXT_NOMBRE_PRODUCTO'],
                                    'codLote' => $asiento_detalle_compra_item['COD_LOTE'],
                                    'nroLineaProducto' => $asiento_detalle_compra_item['NRO_LINEA_PRODUCTO'],
                                );

                                $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                                if (empty($COD_AS_MOV) || trim($COD_AS_MOV) === '') {
                                    throw new \Exception('Error al insertar el movimiento de asiento (línea ' . $contador . ', cuenta ' . $TXT_CUENTA_CONTABLE . '). Posible bloqueo de tabla o timeout del servidor. La operación fue revertida.');
                                }
                            }
                        }
                        $this->validarYGenerarDestinosYBalanceAsiento($codAsientoCompra, $anio_asiento);
                    }
                }

                DB::commit();
                Session::flash('operacion_id', 'NOTA_DEBITO');

                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $fedocumento->ID_DOCUMENTO . ' REPARABLE CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                Session::flash('operacion_id', 'NOTA_DEBITO');

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        }
    }

    public function actionAgregarRecomendacionContabilidad($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Recomendar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();


                $descripcion = $request['descripcion'];

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();

                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'RECOMENDACION POR CONTABILIDAD');
                //geolocalización


                DB::commit();
                return Redirect::to('/gestion-de-contabilidad-aprobar/' . $idopcion)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' RECOMENDACION CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            if ($fedocumento->ind_observacion == 1) {

                return Redirect::to('gestion-de-contabilidad-aprobar/' . $idopcion)->with('errorbd', 'Existen Observaciones pendientes por atender');
            }

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/recomendacioncontabilidad',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }

    public function actionAgregarRecomendacionContabilidadContrato($idopcion, $linea, $prefijo, $idordencompra, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        $idoc = $this->funciones->decodificarmaestraprefijo_contrato($idordencompra, $prefijo);
        $ordencompra = $this->con_lista_cabecera_comprobante_contrato_idoc_actual($idoc);
        $detalleordencompra = $this->con_lista_detalle_contrato_comprobante_idoc($idoc);

        $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $linea)->first();
        $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
        View::share('titulo', 'Recomendar Comprobante');

        if ($_POST) {

            try {

                DB::beginTransaction();
                $pedido_id = $idoc;
                $fedocumento = FeDocumento::where('ID_DOCUMENTO', '=', $pedido_id)->where('DOCUMENTO_ITEM', '=', $linea)->first();
                $descripcion = $request['descripcion'];

                //HISTORIAL DE DOCUMENTO APROBADO
                $documento = new FeDocumentoHistorial;
                $documento->ID_DOCUMENTO = $fedocumento->ID_DOCUMENTO;
                $documento->DOCUMENTO_ITEM = $fedocumento->DOCUMENTO_ITEM;
                $documento->FECHA = $this->fechaactual;
                $documento->USUARIO_ID = Session::get('usuario')->id;
                $documento->USUARIO_NOMBRE = Session::get('usuario')->nombre;
                $documento->TIPO = 'RECOMENDACION POR CONTABILIDAD';
                $documento->MENSAJE = $descripcion;
                $documento->save();


                //geolocalizacion
                $device_info = $request['device_info'];
                $this->con_datos_de_la_pc($device_info, $fedocumento, 'RECOMENDACION POR CONTABILIDAD');
                //geolocalización


                DB::commit();

                //Session::flash('operacion_id', 'CONTRATO');
                return Redirect::to('/aprobar-comprobante-contabilidad-contrato/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('bienhecho', 'Comprobante : ' . $ordencompra->COD_ORDEN . ' RECOMENDACION CON EXITO');
            } catch (\Exception $ex) {
                DB::rollback();
                //Session::flash('operacion_id', 'CONTRATO');
                return Redirect::to('aprobar-comprobante-contabilidad-contrato/' . $idopcion . '/' . $linea . '/' . $prefijo . '/' . $idordencompra)->with('errorbd', $this->formatearMensajeErrorAsiento($ex));
            }


        } else {

            $detalleordencompra = $this->con_lista_detalle_comprobante_idoc_actual($idoc);
            $detallefedocumento = FeDetalleDocumento::where('ID_DOCUMENTO', '=', $idoc)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();
            $tp = CMPCategoria::where('COD_CATEGORIA', '=', $ordencompra->COD_CATEGORIA_TIPO_PAGO)->first();

            $trabajador = STDTrabajador::where('NRO_DOCUMENTO', '=', $fedocumento->dni_usuariocontacto)->first();

            $tarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                //->where('IND_OBLIGATORIO','=',1)
                ->where('TXT_ASIGNADO', '=', 'CONTACTO')
                ->get();


            $documentohistorial = FeDocumentoHistorial::where('ID_DOCUMENTO', '=', $ordencompra->COD_ORDEN)->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)
                ->orderBy('FECHA', 'DESC')
                ->get();


            $archivos = Archivo::where('ID_DOCUMENTO', '=', $idoc)
                ->where('ACTIVO', '=', '1')
                ->where('DOCUMENTO_ITEM', '=', $fedocumento->DOCUMENTO_ITEM)->get();

            $documentoscompra = CMPCategoria::where('TXT_GRUPO', '=', 'DOCUMENTOS_COMPRA')
                ->where('COD_ESTADO', '=', 1)
                ->get();

            $totalarchivos = CMPDocAsociarCompra::where('COD_ORDEN', '=', $ordencompra->COD_ORDEN)->where('COD_ESTADO', '=', 1)
                ->pluck('COD_CATEGORIA_DOCUMENTO')
                ->toArray();

            //dd($totalarchivos);
            //dd($documentoscompra);

            return View::make('comprobante/recomendacioncontabilidadcontrato',
                [
                    'fedocumento' => $fedocumento,
                    'ordencompra' => $ordencompra,
                    'linea' => $linea,
                    'documentoscompra' => $documentoscompra,
                    'detalleordencompra' => $detalleordencompra,
                    'documentohistorial' => $documentohistorial,
                    'archivos' => $archivos,
                    'detallefedocumento' => $detallefedocumento,
                    'tarchivos' => $tarchivos,
                    'totalarchivos' => $totalarchivos,
                    'trabajador' => $trabajador,

                    'tp' => $tp,
                    'idopcion' => $idopcion,
                    'idoc' => $idoc,
                ]);


        }
    }


    public function actionRegistrarActivoFijoCategoria($idopcion, $idoc, $COD_PRODUCTO, Request $request)
    {
        if (!$this->es_documento_valido_para_activo_fijo($idoc)) {
            return response()->json([
                'error' => true,
                'mensaje' => 'El comprobante asociado (Ticket u otro) no califica como Activo Fijo.',
                'idcheckbox' => $request['idcheckbox']
            ]);
        }
        $COD_CAT_ACTFIJO = $request['COD_CATEGORIA_AF'];
        $COD_PRODUCTO = $request['COD_PRODUCTO'];
        $COD_TABLA = $request['COD_TABLA'];
        $NRO_LINEA = $request['NRO_LINEA'];
        $COD_LOTE = $request['COD_LOTE'];
        $CAN_PRODUCTO = $request['CAN_PRODUCTO'];
        $TXT_DETALLE_PRODUCTO = $request['TXT_DETALLE_PRODUCTO'];
        $TXT_NOMBRE_PRODUCTO = $request['TXT_NOMBRE_PRODUCTO'];
        $idcheckbox = $request['idcheckbox'];

        // Respaldo automático: si NRO_LINEA o COD_LOTE vienen vacíos o 0, obtener los valores reales de CMP.DETALLE_PRODUCTO
        if (empty($NRO_LINEA) || $NRO_LINEA == '0' || empty(trim($COD_LOTE))) {
            $realItemModal = DB::table('CMP.DETALLE_PRODUCTO')
                ->where('COD_TABLA', $idoc)
                ->where('COD_PRODUCTO', $COD_PRODUCTO)
                ->where('COD_ESTADO', 1)
                ->first();
            if (!$realItemModal) {
                $realItemModal = DB::table('CMP.DETALLE_PRODUCTO')
                    ->where('COD_TABLA', $idoc)
                    ->where('COD_PRODUCTO', $COD_PRODUCTO)
                    ->orderBy('NRO_LINEA', 'desc')
                    ->first();
            }
            if ($realItemModal) {
                if (empty($NRO_LINEA) || $NRO_LINEA == '0') {
                    $NRO_LINEA = $realItemModal->NRO_LINEA;
                }
                if (empty(trim($COD_LOTE))) {
                    $COD_LOTE = !empty($realItemModal->COD_LOTE) ? $realItemModal->COD_LOTE : '0000000000000000';
                }
                if (empty($CAN_PRODUCTO) || (float)$CAN_PRODUCTO <= 0) {
                    $CAN_PRODUCTO = $realItemModal->CAN_PRODUCTO;
                }
            }
        }
        if (empty(trim($COD_LOTE))) {
            $COD_LOTE = '0000000000000000';
        }
        $error = false;
        $mensaje = 'REGISTRO CATEGORIA EXITOSO';

        try {

            $oeExiste = CMPDetalleProductoAF::where('COD_TABLA', $COD_TABLA)->where('COD_PRODUCTO', $COD_PRODUCTO)
                        ->where(function($q) use ($NRO_LINEA) {
                            if (empty($NRO_LINEA)) {
                                $q->whereNull('NRO_LINEA')->orWhere('NRO_LINEA', '')->orWhere('NRO_LINEA', '0');
                            } else {
                                $q->where('NRO_LINEA', $NRO_LINEA);
                            }
                        })
                        ->first();
                        
            if ($oeExiste) {
                // VALIDAR QUE NO ESTE YA SIENDO PROCESADO O CALCULADO SU DEPRECIACION
                if (1 == 0) {
                    $error = true;
                    $mensaje = 'YA SE ESTA DEPRECIANDO';
                } else {
                    CMPDetalleProductoAF::where('COD_TABLA', $COD_TABLA)->where('COD_PRODUCTO', $COD_PRODUCTO)
                        ->where(function($q) use ($NRO_LINEA) {
                            if (empty($NRO_LINEA)) {
                                $q->whereNull('NRO_LINEA')->orWhere('NRO_LINEA', '')->orWhere('NRO_LINEA', '0');
                            } else {
                                $q->where('NRO_LINEA', $NRO_LINEA);
                            }
                        })
                        ->update([
                            'COD_LOTE' => $COD_LOTE ?? '',
                            'TXT_DETALLE_PRODUCTO' => $TXT_DETALLE_PRODUCTO ?? '',
                            'TXT_NOMBRE_PRODUCTO' => $TXT_NOMBRE_PRODUCTO ?? '',
                            'CAN_PRODUCTO' => $CAN_PRODUCTO ?? 0,
                            'COD_CAT_ACTFIJO' => $COD_CAT_ACTFIJO ?? ''
                        ]);
                }
            } else {
                $oeRegistro = new CMPDetalleProductoAF;
                $oeRegistro->COD_PRODUCTO = $COD_PRODUCTO ?? '';
                $oeRegistro->COD_TABLA = $COD_TABLA ?? '';
                $oeRegistro->COD_LOTE = $COD_LOTE ?? '';
                $oeRegistro->NRO_LINEA = $NRO_LINEA ?? '';
                $oeRegistro->TXT_DETALLE_PRODUCTO = $TXT_DETALLE_PRODUCTO ?? '';
                $oeRegistro->TXT_NOMBRE_PRODUCTO = $TXT_NOMBRE_PRODUCTO ?? '';
                $oeRegistro->CAN_PRODUCTO = $CAN_PRODUCTO ?? 0;
                $oeRegistro->COD_CAT_ACTFIJO = $COD_CAT_ACTFIJO ?? '';
                $oeRegistro->save();
            }

            // =========================================================================
            // GUARDAR / ACTUALIZAR EN dbo.TablaBasePuente
            // =========================================================================
            try {
                $tasa_deprec = (float)($request['tasa_depreciacion'] ?? 10.00);
                $es_arrendamiento = !empty($request['es_arrendamiento']);
                $es_leasing = !empty($request['es_leasing']) ? 1 : 0;
                // La Fecha de Inicio de Depreciación se define exclusivamente en Meta/SIC al transferir
                $fecha_inicio_deprec = null;

                // Consultar datos de la categoría
                $catInfo = DB::table('WEB.categoriaactivofijo')->where('id', $COD_CAT_ACTFIJO)->first();
                $cuentaActivo = ($catInfo && !empty($catInfo->cuenta_activo)) ? (float)$catInfo->cuenta_activo : 333111;
                $tipoActivoNombre = ($catInfo && !empty($catInfo->nombre)) ? $catInfo->nombre : 'ACTIVO FIJO';

                // Area y Proceso solicitados por Contabilidad
                $areaCentroCosto = !empty($request['area']) ? trim($request['area']) : 'Produccion';
                $procesoPlanta = !empty($request['proceso']) ? trim($request['proceso']) : 'Pilado';
                if ($areaCentroCosto == 'Gasto adm') {
                    $procesoPlanta = 'Gastos Adm';
                } else if ($areaCentroCosto == 'Gasto de venta') {
                    $procesoPlanta = 'Gastos de Venta';
                }

                if ($es_arrendamiento) {
                    if ($COD_CAT_ACTFIJO == 'CAF0000000000006' || stripos($tipoActivoNombre, 'MAQUINARIA') !== false) {
                        $cuentaActivo = 322411;
                    } else if ($COD_CAT_ACTFIJO == 'CAF0000000000005' || stripos($tipoActivoNombre, 'EDIFICACION') !== false) {
                        $cuentaActivo = 322311;
                    } else if ($COD_CAT_ACTFIJO == 'CAF0000000000007' || stripos($tipoActivoNombre, 'TRANSPORTE') !== false) {
                        $cuentaActivo = 322511;
                    }
                }

                if ($es_leasing) {
                    if (stripos($tipoActivoNombre, 'LEASING') === false) {
                        $tipoActivoNombre .= ' - LEASING';
                    }
                }

                // Consultar datos del comprobante contable y orden de compra
                $docCtble = DB::table('CMP.REFERENCIA_ASOC as RA')
                    ->join('CMP.DOCUMENTO_CTBLE as DC', 'RA.COD_TABLA_ASOC', '=', 'DC.COD_DOCUMENTO_CTBLE')
                    ->leftJoin('STD.EMPRESA as E', 'DC.COD_EMPR_EMISOR', '=', 'E.COD_EMPR')
                    ->where('RA.COD_TABLA', $COD_TABLA)
                    ->select(
                        'DC.COD_DOCUMENTO_CTBLE',
                        'DC.NRO_SERIE',
                        'DC.NRO_DOC',
                        'DC.FEC_EMISION',
                        'DC.COD_CENTRO',
                        'E.NRO_DOCUMENTO as RUC_PROVEEDOR',
                        'E.NOM_EMPR as NOM_PROVEEDOR'
                    )
                    ->first();

                // Consultar detalle de costo del producto en la OC (priorizando la línea activa COD_ESTADO = 1)
                $dpQuery = DB::table('CMP.DETALLE_PRODUCTO')
                    ->where('COD_TABLA', $COD_TABLA)
                    ->where('COD_PRODUCTO', $COD_PRODUCTO);
                if (!empty($NRO_LINEA) && $NRO_LINEA != '0') {
                    $dpQuery->where('NRO_LINEA', $NRO_LINEA);
                } else {
                    $dpQuery->where('COD_ESTADO', 1);
                }
                $dpItem = $dpQuery->first();
                if (!$dpItem) {
                    $dpItem = DB::table('CMP.DETALLE_PRODUCTO')
                        ->where('COD_TABLA', $COD_TABLA)
                        ->where('COD_PRODUCTO', $COD_PRODUCTO)
                        ->where('COD_ESTADO', 1)
                        ->first();
                }

                $baseCalculo = ($dpItem && !empty($dpItem->CAN_VALOR_VTA)) 
                    ? (float)$dpItem->CAN_VALOR_VTA 
                    : (($dpItem && !empty($dpItem->CAN_PRECIO_UNIT)) ? (float)$dpItem->CAN_PRECIO_UNIT * (float)$CAN_PRODUCTO : 0.0);

                $facturaTexto = $docCtble ? (trim($docCtble->NRO_SERIE) . '-' . trim($docCtble->NRO_DOC)) : '';
                $rucProveedor = $docCtble ? trim($docCtble->RUC_PROVEEDOR) : '';
                $fecAdq = ($docCtble && !empty($docCtble->FEC_EMISION)) ? date('Y-m-d', strtotime($docCtble->FEC_EMISION)) : date('Y-m-d');
                $centroCosto = (!empty($docCtble) && !empty($docCtble->COD_CENTRO)) ? trim($docCtble->COD_CENTRO) : 'CEN0000000000001';
                
                // Fórmulas contables idénticas al Excel de Activos Fijos (Escritorio/202608 Registro Activo Fijo IAIN)
                $tasaDecimal = $tasa_deprec / 100.0; // Tasa en decimal (ej: 10% -> 0.10, 25% -> 0.25)
                // DEPRECIACION POR HORA (Columna AK): = (Tasa / (365 * 24)) * Base de Cálculo
                $deprecPorHora = ($baseCalculo > 0 && $tasaDecimal > 0) ? round(($tasaDecimal / (365.0 * 24.0)) * $baseCalculo, 2) : 0.0;
                
                // Días a depreciar en el mes de inicio (Columna V): Fin de mes - Día de inicio + 1
                $diasMesInicio = 0.0;
                $deprecMesInicio = 0.0;
                if (!empty($fecha_inicio_deprec)) {
                    $tsInicio = strtotime($fecha_inicio_deprec);
                    $ultimoDiaMes = (int)date('t', $tsInicio);
                    $diaInicio = (int)date('j', $tsInicio);
                    $diasMesInicio = (float)($ultimoDiaMes - $diaInicio + 1);
                    if ($diasMesInicio < 0) $diasMesInicio = 0.0;
                    // Depreciación del primer mes (Columna X..AF): = (Tasa / 365) * Base * Días
                    $deprecMesInicio = round(($tasaDecimal / 365.0) * $baseCalculo * $diasMesInicio, 2);
                }
                
                // Depreciación Acumulada inicial y Saldo a depreciar
                $deprecAcumuladaPuente = $deprecMesInicio;
                $saldoDepreciarPuente = round($baseCalculo - $deprecAcumuladaPuente, 2);
                
                $mesesEspanol = [
                    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                ];
                $numMesInicio = !empty($fecha_inicio_deprec) ? (int)date('n', strtotime($fecha_inicio_deprec)) : (int)date('n', strtotime($fecAdq));
                $columnaMesNombre = $mesesEspanol[$numMesInicio] ?? null;

                // Formatear fechas a YYYYMMDD para evitar error de conversión regional en SQL Server
                $fecAdqSql = date('Ymd', strtotime($fecAdq));
                $fechaInicioSql = date('Ymd', strtotime($fecha_inicio_deprec));

                // Buscar si ya existe en TablaBasePuente para actualizar o insertar
                $existePuente = DB::table('dbo.TablaBasePuente')
                    ->where('categoria_activo_fijo_id', $COD_CAT_ACTFIJO)
                    ->where('RUC', $rucProveedor)
                    ->where('FACTURA', $facturaTexto)
                    ->first();

                if ($existePuente) {
                    DB::table('dbo.TablaBasePuente')
                        ->where('codigo', $existePuente->codigo)
                        ->update([
                            'Cuenta' => $cuentaActivo,
                            'Descripcion' => $TXT_NOMBRE_PRODUCTO,
                            'Tipo De Activo' => $tipoActivoNombre,
                            'Base de Calculo' => $baseCalculo,
                            'Fecha De Adq' => DB::raw("CONVERT(datetime, '$fecAdqSql', 112)"),
                            'Fecha De Inicio' => !empty($fecha_inicio_deprec) ? DB::raw("CONVERT(datetime, '$fechaInicioSql', 112)") : null,
                            'Tasa' => $tasa_deprec,
                            'Dias_depreciar_nuevo_mes' => $diasMesInicio,
                            'depreciacion_por_hora' => $deprecPorHora,
                            'Depreciación 2024' => $deprecMesInicio,
                            'Depreciación Acumulada' => $deprecAcumuladaPuente,
                            'Saldo Depr 30#09#2024' => $saldoDepreciarPuente,
                            ($columnaMesNombre ?: 'Septiembre') => $deprecMesInicio,
                            'Centrocosto' => $areaCentroCosto,
                            'proceso' => $procesoPlanta,
                            'es_leasing' => $es_leasing,
                        ]);
                } else {
                    $maxCodigo = DB::table('dbo.TablaBasePuente')->max('codigo');
                    $nuevoCodigo = ($maxCodigo ? (int)$maxCodigo : 0) + 1;

                    DB::table('dbo.TablaBasePuente')->insert([
                        'codigo' => $nuevoCodigo,
                        'Cuenta' => $cuentaActivo,
                        'Descripcion' => $TXT_NOMBRE_PRODUCTO,
                        'ITEM         PLE' => 'IMA' . str_pad($nuevoCodigo, 3, '0', STR_PAD_LEFT),
                        'RUC' => $rucProveedor,
                        'FACTURA' => $facturaTexto,
                        'categoria_activo_fijo_id' => $COD_CAT_ACTFIJO,
                        'Tipo De Activo' => $tipoActivoNombre,
                        'centro' => $centroCosto,
                        // Mes correspondiente a la fecha de inicio de depreciación o adquisición
                        'Mes' => (float)(!empty($fecha_inicio_deprec) ? date('n', strtotime($fecha_inicio_deprec)) : date('n', strtotime($fecAdq))),
                        'Saldo Inicial' => null,
                        'Adiciones_2024' => $baseCalculo,
                        'Base de Calculo' => $baseCalculo,
                        'Fecha De Adq' => DB::raw("CONVERT(datetime, '$fecAdqSql', 112)"),
                        'Fecha De Inicio' => !empty($fecha_inicio_deprec) ? DB::raw("CONVERT(datetime, '$fechaInicioSql', 112)") : null,
                        'Tasa' => $tasa_deprec,
                        'Saldo Inicial Deprec Acum   #' => 0.0,
                        'Dias_depreciar_nuevo_mes' => $diasMesInicio,
                        'depreciacion_por_hora' => $deprecPorHora,
                        'Depreciación 2024' => $deprecMesInicio,
                        'Depreciación Acumulada' => $deprecAcumuladaPuente,
                        'Saldo Depr 30#09#2024' => $saldoDepreciarPuente,
                        ($columnaMesNombre ?: 'Septiembre') => $deprecMesInicio,
                        'Centrocosto' => $areaCentroCosto,
                        'proceso' => $procesoPlanta,
                        'es_leasing' => $es_leasing,
                    ]);
                }
            } catch (\Throwable $exPuente) {
                \Log::error('Error guardando en TablaBasePuente: ' . $exPuente->getMessage());
            }
        } catch (\Throwable $ex) {
            $error = true;
            $mensaje = 'Error al guardar: ' . $ex->getMessage() . ' (Línea ' . $ex->getLine() . ')';
        }

        $datos = [
            'error' => $error,
            'mensaje' => $mensaje,
            'idcheckbox' => $idcheckbox
        ];
        // $rpta = json_encode($datos,true);
        return response()->json($datos);

        // return $rpta;

    }


    public function actionAjaxModalActivoFijoCategoria(Request $request)
    {
        $idoc = $request['idoc'];
        if (!$this->es_documento_valido_para_activo_fijo($idoc)) {
            return "<div class='alert alert-danger' style='margin:20px;'><b>Acción No Permitida:</b> El tipo de comprobante asociado (Ticket u otro no admitido) no califica como Activo Fijo contable.</div>";
        }
        // ajax-modal-detalle-deuda-contrato
        $idopcion = $request['idopcion'];
        $COD_PRODUCTO = $request['codprod'];
        $CAN_PRODUCTO = $request['cantprod'];
        $COD_LOTE = $request['codlote'];
        $NRO_LINEA = $request['nrolinea'];
        $TXT_NOMBRE_PRODUCTO = $request['txtnombprod'];
        $TXT_DETALLE_PRODUCTO = $request['txtdetprod'];
        $idoc = $request['idoc'];
        $idcheckbox = $request['idcheckbox'];

        // Respaldo automático: si NRO_LINEA o COD_LOTE vienen vacíos o 0, obtener los valores reales de CMP.DETALLE_PRODUCTO
        if (empty($NRO_LINEA) || $NRO_LINEA == '0' || empty(trim($COD_LOTE))) {
            $realItemModal = DB::table('CMP.DETALLE_PRODUCTO')
                ->where('COD_TABLA', $idoc)
                ->where('COD_PRODUCTO', $COD_PRODUCTO)
                ->where('COD_ESTADO', 1)
                ->first();
            if (!$realItemModal) {
                $realItemModal = DB::table('CMP.DETALLE_PRODUCTO')
                    ->where('COD_TABLA', $idoc)
                    ->where('COD_PRODUCTO', $COD_PRODUCTO)
                    ->orderBy('NRO_LINEA', 'desc')
                    ->first();
            }
            if ($realItemModal) {
                if (empty($NRO_LINEA) || $NRO_LINEA == '0') {
                    $NRO_LINEA = $realItemModal->NRO_LINEA;
                }
                if (empty(trim($COD_LOTE))) {
                    $COD_LOTE = !empty($realItemModal->COD_LOTE) ? $realItemModal->COD_LOTE : '0000000000000000';
                }
                if (empty($CAN_PRODUCTO) || (float)$CAN_PRODUCTO <= 0) {
                    $CAN_PRODUCTO = $realItemModal->CAN_PRODUCTO;
                }
            }
        }
        if (empty(trim($COD_LOTE))) {
            $COD_LOTE = '0000000000000000';
        }

        $oeProductoQuery = CMPDetalleProducto::where('COD_PRODUCTO', $COD_PRODUCTO)->where('COD_TABLA', $idoc);
        if ($COD_LOTE != '') {
            $oeProductoQuery = $oeProductoQuery->where('COD_LOTE', $COD_LOTE);
        }
        if ($NRO_LINEA != '') {
            $oeProductoQuery = $oeProductoQuery->where('NRO_LINEA', $NRO_LINEA);
        }
        $oeProducto = $oeProductoQuery->first();

        if (!$oeProducto) {
            $oeProducto = (object)[
                'COD_PRODUCTO' => $COD_PRODUCTO,
                'COD_TABLA' => $idoc,
                'CAN_PRODUCTO' => $CAN_PRODUCTO,
                'TXT_NOMBRE_PRODUCTO' => $TXT_NOMBRE_PRODUCTO,
                'NRO_LINEA' => $NRO_LINEA,
            ];
        }

        $combo_categoria_activo_fijo = ['' => 'SELECCIONE OPCION'] + $this->funciones->combo_categoria_activo_fijo();
        
        $oeProductoAFQuery = CMPDetalleProductoAF::where('COD_PRODUCTO', $COD_PRODUCTO)->where('COD_TABLA', $idoc);
        
        if (!empty($COD_LOTE)) {
            $oeProductoAFQuery->where('COD_LOTE', $COD_LOTE);
        }
        
        if (empty($NRO_LINEA)) {
            $oeProductoAFQuery->where(function ($query) {
                $query->whereNull('NRO_LINEA')
                      ->orWhere('NRO_LINEA', '')
                      ->orWhere('NRO_LINEA', '0');
            });
        } else {
            $oeProductoAFQuery->where('NRO_LINEA', $NRO_LINEA);
        }
        
        $oeProductoAF = $oeProductoAFQuery->first();
        
        $select_categoria_id = ($oeProductoAF) ? $oeProductoAF->COD_CAT_ACTFIJO : '';
        
        // Categorias Principales (9 opciones contables)
        $combo_categoria_activo_fijo = [
            '' => 'SELECCIONE CATEGORÍA',
            'CAF0000000000006' => '1.- Maquinaria',
            'CAF0000000000005' => '2.- Edificaciones',
            'CAF0000000000007' => '3.- Transporte',
            'CAF0000000000004' => '4.- Terrenos',
            'CAF0000000000009' => '5.- Muebles y Enseres',
            'CAF0000000000011' => '6.- Equipos Diversos',
            'CAF0000000000020' => '7.- Intangible',
            'OBRAS_EN_CURSO'   => '8.- Obras en curso',
            'POR_RECIBIR'      => '9.- Por recibir'
        ];

        // Sub-opciones para Obras en curso y Por recibir
        $subopciones_obras = [
            '' => 'SELECCIONE SUB-OPCIÓN (OBRAS EN CURSO)',
            'CAF0000000000018' => 'Maquinaria',
            'CAF0000000000017' => 'Edificaciones',
            'CAF0000000000007' => 'Transporte',
            'CAF0000000000009' => 'Muebles y Enseres',
            'CAF0000000000011' => 'Equipos Diversos',
        ];

        $subopciones_por_recibir = [
            '' => 'SELECCIONE SUB-OPCIÓN (POR RECIBIR)',
            'CAF0000000000012' => 'Maquinaria',
            'CAF0000000000005' => 'Edificaciones',
            'CAF0000000000013' => 'Transporte',
            'CAF0000000000014' => 'Muebles y Enseres',
            'CAF0000000000015' => 'Equipos Diversos',
        ];

        // Mapeo inicial si ya tiene categoría registrada
        $select_cat_principal = '';
        $select_sub_opcion = '';
        $es_arrendamiento_inicial = false;
        $es_leasing_inicial = false;

        if (!empty($select_categoria_id)) {
            if (in_array($select_categoria_id, ['CAF0000000000001', 'CAF0000000000002', 'CAF0000000000003'])) {
                $es_arrendamiento_inicial = true;
                $es_leasing_inicial = true;
                if ($select_categoria_id == 'CAF0000000000001') $select_cat_principal = 'CAF0000000000006';
                if ($select_categoria_id == 'CAF0000000000002') $select_cat_principal = 'CAF0000000000005';
                if ($select_categoria_id == 'CAF0000000000003') $select_cat_principal = 'CAF0000000000007';
            } elseif (in_array($select_categoria_id, ['CAF0000000000017', 'CAF0000000000018', 'CAF0000000000019'])) {
                $select_cat_principal = 'OBRAS_EN_CURSO';
                $select_sub_opcion = $select_categoria_id;
            } elseif (in_array($select_categoria_id, ['CAF0000000000012', 'CAF0000000000013', 'CAF0000000000014', 'CAF0000000000015', 'CAF0000000000016'])) {
                $select_cat_principal = 'POR_RECIBIR';
                $select_sub_opcion = $select_categoria_id;
            } elseif (in_array($select_categoria_id, ['CAF0000000000010', 'CAF0000000000011'])) {
                $select_cat_principal = 'CAF0000000000011';
            } elseif (in_array($select_categoria_id, ['CAF0000000000020', 'CAF0000000000021'])) {
                $select_cat_principal = 'CAF0000000000020';
            } else {
                $select_cat_principal = $select_categoria_id;
            }
        }

        // Tasa por defecto
        $mapa_tasas_categorias = DB::table('WEB.categoriaactivofijo')->pluck('tasa_depreciacion', 'id')->toArray();
        $tasa_depreciacion_defecto = (!empty($select_categoria_id) && isset($mapa_tasas_categorias[$select_categoria_id])) ? $mapa_tasas_categorias[$select_categoria_id] : '10.00';
        $fecha_inicio_deprec_defecto = date('Y-m-01');

        // Area y Proceso
        $puenteExistente = null;
        try {
            $docCtbleModal = DB::table('CMP.REFERENCIA_ASOC as RA')
                ->join('CMP.DOCUMENTO_CTBLE as DC', 'RA.COD_TABLA_ASOC', '=', 'DC.COD_DOCUMENTO_CTBLE')
                ->leftJoin('STD.EMPRESA as E', 'DC.COD_EMPR_EMISOR', '=', 'E.COD_EMPR')
                ->where('RA.COD_TABLA', $idoc)
                ->select(
                    'DC.COD_DOCUMENTO_CTBLE',
                    'DC.NRO_SERIE',
                    'DC.NRO_DOC',
                    'E.NRO_DOCUMENTO as RUC_PROVEEDOR'
                )
                ->first();

            if ($docCtbleModal) {
                $rucProv = trim($docCtbleModal->RUC_PROVEEDOR ?? '');
                $facProv = trim(($docCtbleModal->NRO_SERIE ?? '') . '-' . ($docCtbleModal->NRO_DOC ?? ''), '-');

                if (!empty($facProv) || !empty($rucProv)) {
                    $qPuente = DB::table('dbo.TablaBasePuente');
                    if (!empty($rucProv)) {
                        $qPuente->where('RUC', $rucProv);
                    }
                    if (!empty($facProv)) {
                        $qPuente->where('FACTURA', $facProv);
                    }
                    if (!empty($select_categoria_id)) {
                        $qPuente->where('categoria_activo_fijo_id', $select_categoria_id);
                    } elseif (!empty($TXT_NOMBRE_PRODUCTO)) {
                        $qPuente->where('Descripcion', $TXT_NOMBRE_PRODUCTO);
                    }
                    $puenteExistente = $qPuente->first();

                    if (!$puenteExistente && !empty($facProv) && !empty($rucProv)) {
                        $puenteExistente = DB::table('dbo.TablaBasePuente')
                            ->where('RUC', $rucProv)
                            ->where('FACTURA', $facProv)
                            ->first();
                    }
                }
            }
        } catch (\Throwable $exPuenteModal) {
            \Log::error('Error buscando puenteExistente: ' . $exPuenteModal->getMessage());
        }

        $ordenCompra = DB::table('CMP.ORDEN')->where('COD_ORDEN', $idoc)->first();
        $area_oc_raw = ($ordenCompra && !empty($ordenCompra->TXT_CATEGORIA_AREA_EMPRESA)) ? strtoupper(trim($ordenCompra->TXT_CATEGORIA_AREA_EMPRESA)) : '';

        $centro_oc = ($ordenCompra && !empty($ordenCompra->COD_CENTRO)) ? trim($ordenCompra->COD_CENTRO) : '';
        $nom_prod_upper = strtoupper($TXT_NOMBRE_PRODUCTO ?? '');

        $area_defecto = 'Produccion';
        if (
            strpos($area_oc_raw, 'ADM') !== false ||
            strpos($area_oc_raw, 'GERENC') !== false ||
            strpos($area_oc_raw, 'SISTEMA') !== false ||
            strpos($area_oc_raw, 'CONTAB') !== false ||
            strpos($area_oc_raw, 'FINAN') !== false ||
            strpos($area_oc_raw, 'LEGAL') !== false ||
            strpos($area_oc_raw, 'RRHH') !== false ||
            strpos($area_oc_raw, 'RECURSOS') !== false
        ) {
            $area_defecto = 'Gasto adm';
        } elseif (
            strpos($area_oc_raw, 'VENT') !== false ||
            strpos($area_oc_raw, 'COMERC') !== false ||
            strpos($area_oc_raw, 'MARKET') !== false
        ) {
            $area_defecto = 'Gasto de venta';
        } elseif (
            strpos($area_oc_raw, 'PROD') !== false ||
            strpos($area_oc_raw, 'PLANTA') !== false ||
            strpos($area_oc_raw, 'OPERAC') !== false
        ) {
            $area_defecto = 'Produccion';
        } elseif (empty($area_oc_raw)) {
            // Detección complementaria por centro o tipo de producto si la OC no tiene área explícita
            if (
                $centro_oc == 'CEN0000000000013' ||
                strpos($nom_prod_upper, 'LAPTOP') !== false ||
                strpos($nom_prod_upper, 'COMPUTADOR') !== false ||
                strpos($nom_prod_upper, 'IMPRESORA') !== false ||
                strpos($nom_prod_upper, 'LICENCIA') !== false ||
                strpos($nom_prod_upper, 'SOFTWARE') !== false ||
                in_array($select_categoria_id, ['CAF0000000000010', 'CAF0000000000020', 'CAF0000000000021'])
            ) {
                $area_defecto = 'Gasto adm';
            } elseif (
                strpos($nom_prod_upper, 'FURGON') !== false ||
                strpos($nom_prod_upper, 'CAMIONETA') !== false
            ) {
                $area_defecto = 'Gasto de venta';
            }
        }

        $proceso_defecto = 'Pilado';
        if ($puenteExistente) {
            if (!empty($puenteExistente->Centrocosto)) {
                $area_defecto = $puenteExistente->Centrocosto;
            }
            if (!empty($puenteExistente->proceso)) {
                $proceso_defecto = $puenteExistente->proceso;
            }
            if (!empty($puenteExistente->Tasa)) {
                $tasa_depreciacion_defecto = number_format($puenteExistente->Tasa, 2, '.', '');
            }
            if (isset($puenteExistente->es_leasing) && (int)$puenteExistente->es_leasing == 1) {
                $es_leasing_inicial = true;
            } elseif (stripos($puenteExistente->{'Tipo De Activo'} ?? '', 'LEASING') !== false) {
                $es_leasing_inicial = true;
            }
            if (isset($puenteExistente->Cuenta) && in_array((int)$puenteExistente->Cuenta, [322411, 322311, 322511])) {
                $es_arrendamiento_inicial = true;
            }
        }

        $lista_areas = [
            'Gasto adm' => 'Gasto Adm (Administración)',
            'Gasto de venta' => 'Gasto de Venta (Ventas)',
            'Produccion' => 'Producción (Planta)',
        ];

        $lista_procesos = [
            'Pilado' => 'Pilado',
            'Añejamiento' => 'Añejamiento',
            'Mezcla Artesanal' => 'Mezcla Artesanal',
            'Reproceso' => 'Reproceso',
            'Embolsado' => 'Embolsado',
            'Saneamiento' => 'Saneamiento',
            'Secado' => 'Secado',
        ];

        return View::make('comprobante/modal/ajax/mcategoriaactivofijo',
            [
                'COD_PRODUCTO' => $COD_PRODUCTO,
                'CAN_PRODUCTO' => $CAN_PRODUCTO,
                'COD_LOTE' => $COD_LOTE,
                'NRO_LINEA' => $NRO_LINEA,
                'TXT_DETALLE_PRODUCTO' => $TXT_DETALLE_PRODUCTO,
                'TXT_NOMBRE_PRODUCTO' => $TXT_NOMBRE_PRODUCTO,
                'combo_categoria_activo_fijo' => $combo_categoria_activo_fijo,
                'subopciones_obras' => $subopciones_obras,
                'subopciones_por_recibir' => $subopciones_por_recibir,
                'select_categoria_id' => $select_categoria_id,
                'select_cat_principal' => $select_cat_principal,
                'select_sub_opcion' => $select_sub_opcion,
                'es_arrendamiento_inicial' => $es_arrendamiento_inicial,
                'es_leasing_inicial' => $es_leasing_inicial,
                'idopcion' => $idopcion,
                'oeProducto' => $oeProducto,
                'idcheckbox' => $idcheckbox,
                'idoc' => $idoc,
                'mapa_tasas_categorias' => $mapa_tasas_categorias,
                'tasa_depreciacion_defecto' => $tasa_depreciacion_defecto,
                'fecha_inicio_deprec_defecto' => $fecha_inicio_deprec_defecto,
                'lista_areas' => $lista_areas,
                'area_defecto' => $area_defecto,
                'lista_procesos' => $lista_procesos,
                'proceso_defecto' => $proceso_defecto,
                'ajax' => true,
            ]);

    }

    public function actionEliminarActivoFijoCategoria($idoc, $COD_PRODUCTO, $COD_LOTE, $NRO_LINEA, Request $request)
    {
        // $COD_CAT_ACTFIJO        =   $request['COD_CATEGORIA_AF'];
        $COD_PRODUCTO = $request['codprod'];
        $COD_TABLA = $request['idoc'];
        $NRO_LINEA = $request['nrolinea'];
        $COD_LOTE = $request['codlote'];
        $idcheckbox = $request['idcheckbox'];

        // Respaldo automático: si NRO_LINEA o COD_LOTE vienen vacíos o 0, obtener los valores reales de CMP.DETALLE_PRODUCTO
        if (empty($NRO_LINEA) || $NRO_LINEA == '0' || empty(trim($COD_LOTE))) {
            $realItemModal = DB::table('CMP.DETALLE_PRODUCTO')
                ->where('COD_TABLA', $idoc)
                ->where('COD_PRODUCTO', $COD_PRODUCTO)
                ->where('COD_ESTADO', 1)
                ->first();
            if (!$realItemModal) {
                $realItemModal = DB::table('CMP.DETALLE_PRODUCTO')
                    ->where('COD_TABLA', $idoc)
                    ->where('COD_PRODUCTO', $COD_PRODUCTO)
                    ->orderBy('NRO_LINEA', 'desc')
                    ->first();
            }
            if ($realItemModal) {
                if (empty($NRO_LINEA) || $NRO_LINEA == '0') {
                    $NRO_LINEA = $realItemModal->NRO_LINEA;
                }
                if (empty(trim($COD_LOTE))) {
                    $COD_LOTE = !empty($realItemModal->COD_LOTE) ? $realItemModal->COD_LOTE : '0000000000000000';
                }
                if (empty($CAN_PRODUCTO) || (float)$CAN_PRODUCTO <= 0) {
                    $CAN_PRODUCTO = $realItemModal->CAN_PRODUCTO;
                }
            }
        }
        if (empty(trim($COD_LOTE))) {
            $COD_LOTE = '0000000000000000';
        }
        $error = false;
        $mensaje = 'ELIMINACION DE CATEGORIA AF EXITOSA';

        try {

            $oeExiste = CMPDetalleProductoAF::where('COD_TABLA', $COD_TABLA)->where('COD_PRODUCTO', $COD_PRODUCTO)->where('NRO_LINEA', $NRO_LINEA)->first();
            if ($oeExiste) {
                // VALIDAR QUE NO ESTE YA SIENDO PROCESADO O CALCULADO SU DEPRECIACION
                if (1 == 0) {
                    $error = true;
                    $mensaje = 'YA SE ESTA DEPRECIANDO';
                } else {
                    $oeExiste->delete();
                }
            }

        } catch (\Exception $ex) {
            $error = true;
            $mensaje = 'ocurrio un error inesperado ' . $ex;
        }

        $datos = [
            'error' => $error,
            'mensaje' => $mensaje,
            'idcheckbox' => $idcheckbox
        ];
        return response()->json($datos);
    }


}

{{-- estilos comunes de los PDF de TAMPU (constancias, recibos, contratos) --}}
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #343936; line-height: 1.5; }
    .serif { font-family: 'DejaVu Serif', serif; }

    /* marca de agua: el logo grande y casi transparente en el centro de la hoja */
    .agua { position: fixed; top: 300px; left: 178px; width: 440px; height: 440px; opacity: 0.06; z-index: -1; }
    .agua-texto { position: fixed; top: 760px; left: 0; right: 0; text-align: center; font-family: 'DejaVu Serif', serif; font-size: 60px; font-weight: bold; color: #465548; opacity: 0.05; letter-spacing: 18px; z-index: -1; }

    /* cabecera */
    .cabecera { background: #34483e; color: #fff; padding: 26px 48px 22px; }
    .cabecera td { vertical-align: middle; }
    .cab-logo { width: 54px; height: 54px; background: #fff; border-radius: 27px; }
    .marca { font-family: 'DejaVu Serif', serif; font-size: 24px; font-weight: bold; color: #fff; line-height: 1; }
    .lema { font-size: 7.5px; letter-spacing: 2.5px; color: #D8CBB5; font-weight: bold; }
    .codigo-caja { text-align: right; }
    .codigo-caja .etq { font-size: 7.5px; letter-spacing: 2px; color: #D8CBB5; font-weight: bold; }
    .codigo-caja .num { font-family: 'DejaVu Sans Mono', monospace; font-size: 15px; font-weight: bold; color: #fff; }
    .codigo-caja .fecha { font-size: 8.5px; color: #c9d0c6; }
    .tejido td { height: 7px; font-size: 0; line-height: 0; }

    .hoja { padding: 30px 48px 0; }
    .tipo { font-size: 8px; letter-spacing: 3px; font-weight: bold; color: #965c57; }
    h1 { font-family: 'DejaVu Serif', serif; font-size: 25px; line-height: 1.15; margin: 4px 0 8px; color: #343936; }
    h1 em { color: #965c57; font-style: italic; font-weight: normal; }
    .intro { font-size: 11px; color: #4f5650; margin: 0 0 20px; width: 470px; }

    /* sello */
    .sello { position: absolute; top: 158px; right: 52px; width: 104px; height: 104px; border: 3px solid #965c57; border-radius: 55px; text-align: center; color: #965c57; }
    .sello-interno { margin: 5px; height: 88px; border: 1px dashed #965c57; border-radius: 47px; }
    .sello .s1 { font-size: 7px; letter-spacing: 1.5px; font-weight: bold; padding-top: 20px; }
    .sello .s2 { font-family: 'DejaVu Serif', serif; font-size: 12px; font-weight: bold; letter-spacing: 1px; }
    .sello .s3 { font-size: 7px; }

    /* las dos partes */
    .partes { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 18px; }
    .parte { width: 50%; vertical-align: top; background: #F5F3ED; border: 1px solid #e3dccd; border-radius: 10px; padding: 12px 14px; }
    .parte-sep { width: 12px; }
    .parte .rol { font-size: 7.5px; letter-spacing: 2px; font-weight: bold; color: #7a8079; }
    .parte .nombre { font-family: 'DejaVu Serif', serif; font-size: 14px; font-weight: bold; color: #343936; margin: 2px 0 4px; }
    .parte .dato { font-size: 9.5px; color: #4f5650; }
    .barra-color { height: 3px; border-radius: 2px; margin-bottom: 8px; }

    /* detalle */
    .seccion { font-size: 8px; letter-spacing: 2.5px; font-weight: bold; color: #465548; margin: 0 0 6px; }
    .detalle { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    .detalle td { padding: 8px 12px; border-bottom: 1px solid #ebe5d9; font-size: 10.5px; }
    .detalle tr.par td { background: #faf8f3; }
    .detalle td.campo { width: 34%; color: #7a8079; font-size: 9.5px; }
    .detalle td.valor { color: #343936; font-weight: bold; }
    .precio { font-family: 'DejaVu Serif', serif; font-size: 14px; color: #465548; }

    /* consejo */
    .consejo { background: #f3ede0; border-left: 4px solid #b58a4a; border-radius: 0 10px 10px 0; padding: 10px 14px; margin-bottom: 16px; }
    .consejo b { color: #86652f; }

    /* qué sigue */
    .sigue { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 20px; }
    .sigue td { width: 33%; vertical-align: top; padding: 0 10px 0 0; }
    .sigue .n { width: 22px; height: 18px; padding-top: 4px; line-height: 14px; border-radius: 11px; background: #465548; color: #fff; text-align: center; font-weight: bold; font-size: 10px; margin-bottom: 6px; }
    .sigue b { display: block; font-size: 10.5px; color: #343936; }
    .sigue span.t { font-size: 9.5px; color: #4f5650; }

    /* verificación */
    .verifica { width: 100%; border: 1px solid #d8cbb5; border-radius: 10px; }
    .verifica td { padding: 10px 14px; vertical-align: middle; font-size: 9px; color: #4f5650; }
    .verifica .qr { width: 96px; padding: 8px !important; }
    .verifica .qr img { width: 92px; height: 92px; }
    .verifica .v-tit { font-weight: bold; color: #343936; font-size: 10.5px; margin-bottom: 2px; }
    .verifica .v-cod { margin: 5px 0 2px; font-size: 9px; }
    .verifica .v-cod b { font-family: 'DejaVu Sans Mono', monospace; font-size: 11px; color: #34483e; letter-spacing: 1px; }
    .verifica .url { font-family: 'DejaVu Sans Mono', monospace; font-size: 9px; color: #53677a; }
    .firma { text-align: right; width: 190px; }
    .firma .linea { border-top: 1px solid #343936; padding-top: 4px; font-size: 8.5px; color: #4f5650; }
    .firma .nombre-firma { font-family: 'DejaVu Serif', serif; font-style: italic; font-size: 15px; color: #465548; }

    /* pie */
    .pie { position: fixed; bottom: 0; left: 0; right: 0; }
    .pie-texto { background: #efeadf; padding: 9px 48px; font-size: 8px; color: #7a8079; }
    .pie-texto td { font-size: 8px; color: #7a8079; }

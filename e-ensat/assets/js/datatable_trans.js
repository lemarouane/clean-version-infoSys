langue = $('#langue').val() ;
if(langue=='ar-AR'){langue='ar'}
langue_file = "https://cdn.datatables.net/plug-ins/1.13.1/i18n/"+langue+".json" ;
//langue_file = "https://localhost:8000/build/"+langue+".json" ;
$('#example').DataTable( {
    language: {
        url: langue_file,
    },
    stateSave: true,
    "bDestroy": true,
    order: [[0, 'desc']]
} );


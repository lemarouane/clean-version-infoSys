$('#ordre_mission_nbJour').keypress(function(e) {
    return false
});
$('#ordre_mission_dateDebut').keypress(function(e) {
    return false
});
$('#ordre_mission_dateFin').keypress(function(e) {
    return false
});
$("#ordre_mission_dateDebut").attr("autocomplete", "off");
$("#ordre_mission_dateFin").attr("autocomplete", "off");


$('#ordre_mission_valeurAutre').prop('value',null);
$('#ordre_mission_valeurAutre').hide();
$("label[for='ordre_mission_valeurAutre']").hide();

$('#ordre_mission_valeurProjet').prop('value',null);
$('#ordre_mission_valeurProjet').hide();
$("label[for='ordre_mission_valeurProjet']").hide();

$('#ordre_mission_financementMission_3').on('change',function(){
      if($('#ordre_mission_financementMission_3').is(":checked"))
        {
          $('#ordre_mission_valeurAutre').show();
          $("label[for='ordre_mission_valeurAutre']").show();
          $("#ordre_mission_valeurAutre").prop('required', true);
        }
      else
        {
          $("#ordre_mission_valeurAutre").prop('required', false);
          $('#ordre_mission_valeurAutre').prop('value',null);
          $('#ordre_mission_valeurAutre').hide();
          $("label[for='ordre_mission_valeurAutre']").hide();
        }

  });
 $('#ordre_mission_financementMission_2').on('change',function(){
      if($('#ordre_mission_financementMission_2').is(":checked"))
        {
          $("#ordre_mission_valeurProjet").prop('required', true);
          $('#ordre_mission_valeurProjet').show();
          $("label[for='ordre_mission_valeurProjet']").show();

        }
      else
        {
          $("#ordre_mission_valeurProjet").prop('required', false);
          $('#ordre_mission_valeurProjet').prop('value',null);
          $('#ordre_mission_valeurProjet').hide();
          $("label[for='ordre_mission_valeurProjet']").hide();
        }});


        $("label[for='ordre_mission_financementMission_0']").hide();
        $('#ordre_mission_financementMission_0').hide();

        $('#ordre_mission_typeMission').on('change',function(){

          if($("#ordre_mission_typeMission").val()=="R"){
            $("label[for='ordre_mission_financementMission_0']").show();
            $('#ordre_mission_financementMission_0').show();
    
          }else{
              $("label[for='ordre_mission_financementMission_0']").hide();
              $('#ordre_mission_financementMission_0').hide();
          }
    

        });

     









var annee = new Date().getFullYear().toString() ;


$('.jsom-datepicker').datepicker.dates['fr-FR'] = {
    days: ["Dimanche", "Lundi", "Mardi", "Mercredi", "Jeudi", "Vendredi", "Samedi"],
    daysShort: ["Dim", "Lun", "Mar", "Mer", "Jeu", "Ven", "Sam"],
    daysMin: ["Di", "Lu", "Ma", "Me", "Je", "Ve", "Sa"],
    months: ["Janvier", "Fevrier", "Mars", "Avril", "Mai", "Juin", "juillet", "Aout", "Septembre", "Octobre", "Novembre", "Decembre"],
    monthsShort: ["Jan", "Fev", "Mar", "Avr", "Mai", "Jun", "Jul", "Aou", "Sep", "Oct", "Nov", "Dec"],
    today: "Aujourd'hui",
    clear: "Effacer",
    format: "yyyy-mm-dd",
    titleFormat: "yyyy MM",
    weekStart: 1,
};

//                 nouvel an  -    manif.indep    - f.travail       - f.trone      - j.oued dahab   - revolution rp     - ann r     -  marche verte -     f.indep
var vacances = [annee+"-01-01" ,,annee+"-01-11" , annee+"-05-01" , annee+"-07-30" , annee+"-08-14", annee+"-08-20" , annee+"-08-21" , annee+"-11-06" , annee+"-08-18" ];
$('.jsom-datepicker').datepicker({
  //  daysOfWeekDisabled: [0,6],
    autoclose : true ,
    language : "fr-FR",
    todayHighlight : true,
    orientation: 'right bottom',
    startDate: new Date(),
   // datesDisabled: vacances
});
  


function calcDaysWV(dDate1, dDate2) {   
    nb_days = (Math.floor((dDate2.getTime() - dDate1.getTime()) / 86400000)) + 1 ; 
    result = 1 ;
    day_start = dDate1 ;

for (let i = 1; i < nb_days; i++) {
     day_start.setDate(day_start.getDate() + 1) ;
     
     day_str = fixDigit(day_start.getDate()) ;
     month_str = fixDigit(day_start.getMonth() + 1) ;
     year_str = day_start.getFullYear() ;

    if(!vacances.includes(year_str.toString()+"-"+month_str.toString()+"-"+day_str.toString()) && day_start.getDay()!=0  && day_start.getDay()!=6 )     // 6=samedi ,0=dimanche   
    {
     result ++ ;
    }
      } 
     return result ;
}  

function fixDigit(val){
    return val.toString().length === 1 ? "0" + val : val;
  }



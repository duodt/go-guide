  <?php 
require_once __DIR__ . '/includes/config.php';

$RouteID=$_GET['ID']; 


$eleArray = array();
$result = $db->query("SELECT idx FROM tracks where route_id='$RouteID' order by idx asc");
while($row = $result->fetch_row()) {
    $eleArray[] = $row;
}
$Rows=json_encode($eleArray);
$Rows=str_replace("[","","$Rows");
$Rows=str_replace("]","","$Rows");
$Rows=str_replace('"','',"$Rows");
//echo $Rows;
?>
                                
<?php 
$valArray = array();
$result = $db->query("SELECT ele FROM tracks where route_id='$RouteID' order by idx asc");
while($row = $result->fetch_row()) {
    $valArray[] = $row;
}
$ele=json_encode($valArray);
$ele=str_replace("[","","$ele");
$ele=str_replace("]","","$ele");
$ele=str_replace('"','',"$ele");
//echo $ele;
?>                                

  
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.5.0/Chart.min.js"></script>


<canvas id="myChart" style="width:100%;max-width:100%;height:130px"></canvas>

<script>
const xValues = [<?php echo $Rows ?>];
const yValues = [<?php echo $ele ?>];

new Chart("myChart", {
  type: "line",
  data: {
    labels: xValues,
    datasets: [{
      fill: true,
      pointRadius: 1,
      borderColor: "rgb(0, 0, 0)",
        borderWidth: 2,
        pointStyle:false,
        tension: 0,
      data: yValues
    }]
  },    
  options: {
      
    legend: {display: false},
    title: {
      display: false,
      text: "",
      fontSize: 16
    },
       scales: {
    xAxes: [{
     ticks: {
                    display: false //this will remove only the label
                },
        gridLines: {
                display:false
            }
    }], yAxes: [{
     ticks: {
                    display: false //this will remove only the label
                },
        gridLines: {
                display:false
            }
    }],
           
  }
      
  }
});

</script>


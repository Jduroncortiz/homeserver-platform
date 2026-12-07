function loadCropNames() {
  fetch("php/get-crop-names.php")
    .then(response => response.json())
    .then(data => {
      if (data.name1) {
        const cropName1 = document.getElementById("cropName1");
        const ledName1 = document.getElementById("ledName1");
        const sensorSet1 = document.getElementById("sensorSet1");
        const graphName1 = document.getElementById("graphName1");
        const alarmCrop1Title = document.getElementById("alarmCrop1Title");
        
        if (cropName1) cropName1.textContent = data.name1 + " (Last)";
        if (alarmCrop1Title) alarmCrop1Title.textContent = data.name1;
        if (ledName1) ledName1.textContent = "Luces " + data.name1;
        if (sensorSet1) sensorSet1.textContent = "Sensores: " + data.name1;
		if (graphName1) {
          const parts = graphName1.textContent.split(" - ");
          graphName1.textContent = data.name1 + " - " + (parts[1] || "");
        }
      }
      if (data.name2) {
        const cropName2 = document.getElementById("cropName2");
        const ledName2 = document.getElementById("ledName2");
        const sensorSet2 = document.getElementById("sensorSet2");
        const graphName2 = document.getElementById("graphName2");
        const alarmCrop2Title = document.getElementById("alarmCrop2Title");
        
		if (cropName2) cropName2.textContent = data.name2 + " (Last)";
        if (alarmCrop2Title) alarmCrop2Title.textContent = data.name2;
        if (ledName2) ledName2.textContent = "Luces " + data.name2;
        if (sensorSet2) sensorSet2.textContent = "Sensores: " + data.name2;
        if (graphName2) {
          const parts = graphName2.textContent.split(" - ");
          graphName2.textContent = data.name2 + " - " + (parts[1] || "");
        }
      }
    })
    .catch(error => {
      console.error("Error loading crop names:", error);
    });
}

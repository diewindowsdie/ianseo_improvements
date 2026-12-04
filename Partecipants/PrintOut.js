function CheckOrisTeam(obj) {
	var href='';
	var vals=$('#TeamEvents').val();
	let url=new URL(obj.href);

	if(vals.length>0) {
		obj.href=url.pathname+'?'+$.param({TeamEvents:vals});
	} else {
		obj.href=url.pathname;
	}
}

function printCountries() {
	var href='OrisCountry.php?SinglePage=1';
	if($('#CoDoB:checked').length>0) {
		href+='&dob=1';
	}
	if($('#CoContacts:checked').length>0) {
		href+='&contacts=1';
	}
	if($('#CoMissing:checked').length>0) {
		href+='&missing=1';
	}
	if($('#CoPictures:checked').length>0) {
		href+='&retake=1';
	}
	window.open(href);
}

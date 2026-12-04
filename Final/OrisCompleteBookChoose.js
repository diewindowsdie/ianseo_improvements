function setAllCheck(name, rifCheck) {
	var rif = document.getElementById(rifCheck);
	var chks = document.getElementsByName(name);
	for (var i = 0; i < chks.length; ++i) {
		if (chks[i].type == "checkbox") {
			chks[i].checked = rif.checked;
		}
	}
}

function SelectBook(obj) {
	$(".InBook [type=\"checkbox\"]").prop("checked", obj.checked);
}

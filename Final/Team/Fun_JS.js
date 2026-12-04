/* Folder Final/Team*/

/*
	---------------------------------- Funzioni associate a InsertPoint2.php ----------------------------------
*/

/*
	- ChangePhase(NewPhase)
	Cambia la fase con NewPhase
	Se Sch!=0 allora sto passando uno schedule
*/
function ChangePhase(NewPhase,Sch)
{

	if (Sch==0)
	{
		document.getElementById('d_Phase').value=NewPhase;
	}
	else
	{
		document.getElementById('x_Session').value=NewPhase;
	}
	document.Frm.submit();
}

/*
	---------------------------------- Funzioni associate a ListEvents.php ----------------------------------
*/

/*
	Mi serve per riportare al valore vecchio, la fase nel caso uno decida di annullare l'operazione
*/
var OldPhase = -1;

/*
	- SetOldPhase(Value)
	Setta OldPhase a Value
*/
function SetOldPhase(Value)
{
	OldPhase=Value;
}

/*
	---------------------------------- Funzioni associate a InsertPoint_Bra.php ----------------------------------
*/

/*
	- BlockPhase(Phase,EnValue,DisValue)
	Blocca/Sblocca una fase
	Phase è la fase da gestire (0 agisce sia sull'oro che sul bronzo)
	EnValue è il valore Del bottone quando la fase è attiva,DisValue è quello
	di fase bloccata.EnValue si scambia con DisValue e vice-versa.

	NumTiebreak è il numero di frecce di tiebreak

	Phase == 0 allora il matchno va da 0 a 3
	negli altri casi va da 2*Phase a 4*Phase-1
*/
function BlockPhase(Phase) {
	var Button = $('#CmdBlockPhase_' + Phase);

	var Disable=(Button.val()==CmdDisable);
	Button.val(Disable ? CmdEnable : CmdDisable);

	let url=new URL(window.location.href)

	if(Disable) {
		window.history.pushState("", "", url.origin+url.pathname);
	} else {
		window.history.pushState("", "", url.origin+url.pathname+'?active='+Phase);
	}

	$('.ph-'+Phase).find('select,input').each(function() {
		this.disabled=Disable;
		$(this).toggleClass('disabled', Disable);
	});
}


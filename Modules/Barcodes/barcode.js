$(function() {
    inputFocus();
});

function inputFocus() {
    $('#bib').focus();
}

function refreshForm(resetBcode=false) {
    if(resetBcode) {
        $('input[name=B]').val('');
    }
    $('#Frm').submit();
}
function sendTarget(tgt) {
    $('#bib').val('@'+tgt);
    $('#Frm').submit();
}

function confirmFullSigned() {
    if(confirm(MsgConfirm)) {
        window.location.href = window.location.href.replace(/&B=[^&]+/, '').replace(/&C=[^&]+/, '')+'&C=ALL-SIGNED';
    }
}
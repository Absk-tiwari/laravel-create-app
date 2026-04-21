const currency = localStorage.getItem('currency')
function success (msg) {
    window.notify.success(msg)
}
function error (msg) {
    window.notify.error(msg)
}
function warning(msg) {
    window.notify.warning(msg)
}
function toast(msg) {
    window.notify.toast(msg)
}

function capitalFirst(string) {
    if (!string) return string; // Handle empty or null strings
    if(string.includes(' ')){
        let str= '';
        string.split(' ').forEach( part => {
           str+=' '+ part.charAt(0).toUpperCase() + part.slice(1);
        })
        return str;
    }
    return string.charAt(0).toUpperCase() + string.slice(1);
}

function validate(fields,exceptions=[]){
    let result={}
    var shouldGo=true;
    if(exceptions.length)
    {
        exceptions.forEach( item => {
            delete fields[item]
        })
    }
    fields.forEach(f =>
    {
        let shout = '';
        let invalid = false;
        let tInputs = [$(`input[name=${f}]`), $(`select[name=${f}]`), $(`textarea[name=${f}]`), $(`.${f}`)]
        // if(fields[f]==null || fields[f].length===0)
        // {
        //     result[f]=`Required!`;
        //     shouldGo=false;
        //     invalid = true;
        // }
        tInputs.forEach( input => {

            if($(input).val()?.length == 0)
            {
                invalid = true;
                result[f]=`Required!`;
                shouldGo=false;
            }
            // if(shout)
            // {
            //     if($(input).parents('.col-md-12, .col').find('small.text-danger').length)
            //     {
            //         $(input).parents('.col-md-12, .col').find('small.text-danger').text(shout)
            //     } else {
            //         $(input).parents('.col-md-12, .col').append('<small class="text-danger">'+shout+'</small>')
            //     }
            // } else {
            //     $(input).parents('.col-md-12, .col').find('small.text-danger').remove()
            // }
            if(invalid){
                shouldGo = false;
                $(input).addClass('placeholder-error').attr('placeholder',result[f])//.css('border','1px solid red');
            } else {
                $(input).removeClass('placeholder-error').attr('placeholder',result[f])//.css('border','');
            }
        })
    })
    return {result, shouldGo};
}


const wrapText = (text, maxLength) => {

    if (text?.length > maxLength) {
        let truncatedText = text.substring(0, maxLength) + '...';
        return truncatedText;
    }
    return text
}

function chunk(array, size, uncategorized = false) {
    const result = [];
    if(!array) return []
    if(uncategorized && !done) array.unshift({})
    for (let i = 0; i < array.length; i += size) {
        // Use slice to get a chunk of the specified size and push it to the result array
        result.push(array.slice(i, i + size));
    }

    return result;
}

function hexToRgb(hex) {
    // Remove the '#' if present

    if(!hex || typeof hex == 'object'){
        return hex
    }

    hex = hex.replace(/^#/, '');
    // Convert shorthand hex (e.g., #03F) to full form (e.g., #0033FF)
    if (hex.length === 3) {
        hex = hex.split('').map(h => h + h).join('');
    }
    // Convert hex to RGB
    const r = parseInt(hex.slice(0, 2), 16);
    const g = parseInt(hex.slice(2, 4), 16);
    const b = parseInt(hex.slice(4, 6), 16);

    return { r, g, b };
}

function isColorDark(hexColor) {
    // Convert hex color to RGB
    let output = hexToRgb(hexColor)
    if(output === undefined) return hexColor
    const { r, g, b } = output

    // Calculate the luminance
    const luminance = 0.299 * r + 0.587 * g + 0.114 * b;

    // Return true if the color is dark, else false
    return luminance < 128;
}


const howLong = date => {

	let today = new Date()
	if(typeof date !== 'object'){
		date = new Date(date)
	}
	let diffTime = Math.abs(today - date); // returns the diff in milliseconds
	let seconds = diffTime / 1000
	seconds = parseInt(seconds)
	// 1 hour = 3600
	// 1 day = 3600 * 24
	// 1 week = 3600 * 24 * 7
	let outputDiff
	if(seconds < 3600 && seconds > 60){
		let totalmins = seconds / 60
		outputDiff = Math.round(totalmins)+'m ago'
	}else if(seconds >= 3600 && seconds < 86400){
		let totalhrs = seconds / 3600
		outputDiff = Math.round(totalhrs)+'h ago'
	}else if(seconds >= 3600 * 24 && seconds < 3600 * 24 * 7){
		let totaldays = seconds / 86400
		outputDiff = Math.round(totaldays)+'d ago'
	}else if(seconds >= 3600 * 24 * 7 ){
		let totalweeks = seconds / 604800
		outputDiff = Math.round(totalweeks)+'w ago'
	}else if(seconds >= 365*24*60*60 ){
		let totalyrs = seconds / 604800
		outputDiff = Math.round(totalyrs)+'y ago'
	}else if(seconds < 60 && seconds > 10){
		outputDiff = Math.round(seconds)+'s ago'
	}else if(seconds < 10){
		outputDiff = ' just now'
	}
	// console.log(outputDiff)
	return outputDiff

}

function toServer (payload) {

    if(typeof $!== undefined) {
        const type = payload.type? payload.type: (payload.data ? "POST": "GET");
        const params = {
            url: payload.url,
            type,
        }
        if(type!=='GET') {
            params.data = { ...payload.data, _token }
        }
        if(payload.success === undefined) {
            params.success = res => {
                if(res.status) {
                    return success(res.message);
                }
                if(res.message) error(res.message)
                console.log(res);
                if(payload.added) {
                    payload.added();
                }
            }
        } else {
            params.success = payload.success
        }

        // console.log(params);

        $.ajax({
            ...params,
            error: res => {
                error("Something went wrong!");
                console.log(res);
            }
        }).done(()=>{
            if(payload.done) {
                payload.done()
            }
        });
    }
}

// The page only talks to our backend (api/...). The backend talks to the public API.
$(function () {
    const LIGHT = {
        day: { css: 'alert-success', text: 'dan, ima dovoljno svjetla za let.' },
        twilight: { css: 'alert-warning', text: 'sumrak, svjetlo je slabo.' },
        night: { css: 'alert-danger', text: 'noć, izaberite drugo vrijeme.' }
    };

    function range(period) {
        return period.from + ' – ' + period.to;
    }

    function row(label, value) {
        return $('<tr>').append($('<th scope="row">').text(label), $('<td class="text-end">').text(value));
    }

    function showError(message) {
        $('#result').addClass('d-none');
        $('#error').text(message).removeClass('d-none');
    }

    function showResult(data) {
        const light = LIGHT[data.light];
        $('#error').addClass('d-none');
        $('#light').attr('class', 'alert ' + light.css).text('U ' + data.time + ' je ' + light.text);
        $('#title').text(data.city + ', ' + data.date.split('-').reverse().join('.') + '.');
        $('#rows').empty().append(
            row('Dnevno svjetlo u radnom vremenu (08–18 h)', range(data.flightWindow)),
            row('Izlazak sunca', data.sunrise),
            row('Zalazak sunca', data.sunset),
            row('Zlatni sat ujutro (približno)', range(data.goldenMorning)),
            row('Zlatni sat navečer (približno)', range(data.goldenEvening))
        );
        $('#result').removeClass('d-none');
    }

    function load() {
        $('#show').prop('disabled', true);
        $.ajax({
            url: 'api/flight-light.php',
            data: { city: $('#city').val(), date: $('#date').val(), time: $('#time').val() },
            dataType: 'json'
        })
            .done(showResult)
            .fail(function (xhr) {
                showError(xhr.responseJSON?.error ?? 'Došlo je do greške, pokušajte ponovo.');
            })
            .always(function () {
                $('#show').prop('disabled', false);
            });
    }

    $('#search').on('submit', function (event) {
        event.preventDefault();
        load();
    });

    const now = new Date();
    const pad = (number) => String(number).padStart(2, '0');
    $('#date').val(now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()));
    $.getJSON('api/health.php', function (health) { $('#version').text(health.commit); });
    load();
});

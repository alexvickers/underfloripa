<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/calendar.php';

$events = get_query_var('selected_event_ids', []);

if (empty($events)) {
    $events = get_field('selected_event');
}

if (empty($events)) {
    echo '<p>Nenhum evento selecionado.</p>';
    return;
}

usort($events, function ($a, $b) {
    $date_a = strtotime(get_post_meta($a, 'event_date', true));
    $date_b = strtotime(get_post_meta($b, 'event_date', true));
    return $date_a - $date_b;
});

$is_multiple = count($events) > 1;

// On the event's own page the title above already gives its name and city.
$is_own_page = !$is_multiple && is_singular('event') && (int) reset($events) === get_queried_object_id();
?>

<div class="event-details">
    <h3>
        <?php echo $is_multiple ? 'Serviços' : 'Serviço'; ?>:
    </h3>

    <?php foreach ($events as $event_id) {
        $event_name = get_the_title($event_id);
        $event_date_raw = get_post_meta($event_id, 'event_date', true);

        $event_date = '';
        if ($event_date_raw) {
            $event_date_obj = DateTime::createFromFormat('Ymd', $event_date_raw);
            if ($event_date_obj) {
                $month_names = [
                    'January' => 'janeiro',
                    'February' => 'fevereiro',
                    'March' => 'março',
                    'April' => 'abril',
                    'May' => 'maio',
                    'June' => 'junho',
                    'July' => 'julho',
                    'August' => 'agosto',
                    'September' => 'setembro',
                    'October' => 'outubro',
                    'November' => 'novembro',
                    'December' => 'dezembro'
                ];
                $day = $event_date_obj->format('j');
                $month_en = $event_date_obj->format('F');
                $month_pt = $month_names[$month_en] ?? strtolower($month_en);
                $year = $event_date_obj->format('Y');
                $event_date = "{$day} de {$month_pt}, {$year}";
            }
        }

        $doors_time_raw = get_post_meta($event_id, 'doors_time', true);
        $doors_time = uf_format_doors_time($doors_time_raw) ?: 'A confirmar';
        $min_age = get_post_meta($event_id, 'min_age', true);
        $tickets_link = get_post_meta($event_id, 'ticket_link', true);
        $lineup = get_post_meta($event_id, 'lineup', true);
        $opening_acts = get_post_meta($event_id, 'opening_acts', true);
        $tour = get_post_meta($event_id, 'tour', true);

        $venue = get_field('venue_post', $event_id);
        $venue_name = $venue_address = $venue_city = '';

        if ($venue) {
            $venue_name = get_the_title($venue->ID);
            $venue_address = get_field('venue_address', $venue->ID);
            $venue_city = uf_get_venue_city_name($venue);
        }
    ?>
        <div class="event-details__item">
            <ul>
                <?php if (!$is_own_page) { ?>
                    <li>
                        <h3>
                            <?php echo esc_html($event_name); ?>
                            <?php if (!empty($tour)) {
                                echo ' - ' . esc_html($tour);
                            } ?>
                        </h3>
                        <h4><?php echo esc_html($venue_city); ?></h4>
                    </li>
                <?php } elseif (!empty($tour)) { ?>
                    <li><strong>Turnê:</strong> <?php echo esc_html($tour); ?></li>
                <?php } ?>

                <?php if (!empty($lineup)) { ?>
                    <li class="posted-on"><strong>Com:</strong> <?php echo esc_html($lineup); ?></li>
                <?php } ?>

                <?php if (!empty($opening_acts)) { ?>
                    <li><strong>Abertura com:</strong> <?php echo esc_html($opening_acts); ?></li>
                <?php } ?>

                <li><strong>Data:</strong> <?php echo esc_html($event_date); ?></li>
                <li><strong>Local:</strong> <?php echo esc_html($venue_name); ?></li>
                <?php
                $full_address = implode(', ', array_filter([$venue_address, $venue_city]));
                if ($full_address !== '') { ?>
                    <li><strong>Endereço:</strong> <?php echo esc_html($full_address); ?></li>
                <?php } ?>
                <li><strong>Abertura das Portas:</strong> <?php echo esc_html($doors_time); ?></li>
                <?php if (!empty($min_age)) { ?>
                    <li><strong>Censura:</strong> <?php echo esc_html($min_age); ?></li>
                <?php } ?>

                <?php
                $google_calendar_url = uf_get_event_google_calendar_url($event_id);
                if ($google_calendar_url !== '') { ?>
                    <li class="event-details__calendar">
                        <strong>Salvar na agenda:</strong>
                        <a href="<?php echo esc_attr($google_calendar_url); // esc_url() would delete the line breaks. ?>" target="_blank" rel="noopener nofollow">Google</a>
                        ou <a href="<?php echo esc_url(uf_get_event_ics_url($event_id)); ?>" rel="nofollow">Apple/Outlook</a>
                    </li>
                <?php } ?>

                <?php
                $free_event = get_field('free_event', $event_id);
                $ticket_office = get_field('ticket_office', $event_id);

                if (uf_is_past_event($event_id)) { ?>
                    <li class="event-details__past"><strong>Este show já aconteceu.</strong></li>
                <?php } elseif ($free_event) { ?>
                    <li><strong>Evento Gratuito</strong></li>
                <?php } elseif ($ticket_office) { ?>
                    <li><strong>Ingressos apenas na bilheteria na hora do evento.</strong></li>
                <?php } elseif (!empty($tickets_link)) { ?>
                    <li class="event-details__tickets">
                        <a href="<?php echo esc_url($tickets_link); ?>" target="_blank" rel="noopener" class="button">
                            Garanta seu Ingresso
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>
</div>
<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
use Elementor\Plugin;
use Elementor\Controls_Manager;
use Elementor\Repeater;
   
class MPM_Multi_Point_Map_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'mpm_multi_point_map';
    }

    public function get_title() {
        return __( 'Multi Point Map', 'multi-point-map' );
    }

    public function get_icon() {
        return 'eicon-map-pin';
    }

    public function get_categories() {
        return [ 'general' ];
    }

    public function get_style_depends() {
        return [ 'mpm-leaflet-css', 'mpm-style' ];
    }

    public function get_script_depends() {
        return [ 'mpm-leaflet-js' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'section_map_settings',
            [ 'label' => __( 'Map Settings', 'multi-point-map' ) ]
        );

        $this->add_control(
            'center_lat',
            [
                'label' => __( 'Center Latitude', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '23.752996',
            ]
        );

        $this->add_control(
            'center_lng',
            [
                'label' => __( 'Center Longitude', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '90.391797',
            ]
        );

        $this->add_control(
            'zoom',
            [
                'label' => __( 'Zoom', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 16,
                'min' => 1,
                'max' => 22,
            ]
        );

        $this->end_controls_section();

        // Repeater for points
        $this->start_controls_section(
            'section_points',
            [ 'label' => __( 'Map Points', 'multi-point-map' ) ]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control(
            'point_title',
            [
                'label' => __( 'Title', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'New Point', 'multi-point-map' ),
            ]
        );

        $repeater->add_control(
            'point_lat',
            [
                'label' => __( 'Latitude', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '23.752996',
            ]
        );

        $repeater->add_control(
            'point_lng',
            [
                'label' => __( 'Longitude', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '90.391797',
            ]
        );

        $repeater->add_control(
            'point_description',
            [
                'label' => __( 'Description (HTML allowed)', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::WYSIWYG,
                'default' => '',
                'placeholder' => __( 'Enter description for the marker popup', 'multi-point-map' ),
            ]
        );

        $repeater->add_control(
            'point_icon',
            [
                'label' => __( 'Marker Icon (optional)', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::MEDIA,
                'default' => [ 'url' => '' ],
            ]
        );

        $this->add_control(
            'points_list',
            [
                'label' => __( 'Points', 'multi-point-map' ),
                'type' => \Elementor\Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'default' => [
                    [
                        'point_title' => __( 'JB Auto (main)', 'multi-point-map' ),
                        'point_lat' => '23.752996',
                        'point_lng' => '90.391797',
                        'point_description' => '<strong>JB Auto (main)</strong><br>জেবি অটো (মেইন)',
                    ],
                    [
                        'point_title' => 'WASA Bhaban',
                        'point_lat' => '23.753267663565587',
                        'point_lng' => '90.39256561741301',
                    ],
                ],
                'title_field' => '{{{ point_title }}}',
            ]
        );

        $this->end_controls_section();

    }

    protected function render() {

        $settings = $this->get_settings_for_display();
        $points = ! empty( $settings['points_list'] ) ? $settings['points_list'] : [];
        $center_lat = isset( $settings['center_lat'] ) ? $settings['center_lat'] : '23.752996';
        $center_lng = isset( $settings['center_lng'] ) ? $settings['center_lng'] : '90.391797';
        $zoom = isset( $settings['zoom'] ) ? (int) $settings['zoom'] : 16;

        // Unique map id so multiple widgets can exist on a page
        $map_id = 'mpm-map-' . esc_attr( uniqid() );

        // Prepare points array for JSON
        $js_points = [];
        foreach ( $points as $p ) {
            $js_points[] = [
                'title' => isset( $p['point_title'] ) ? $p['point_title'] : '',
                'lat' => isset( $p['point_lat'] ) ? (float) $p['point_lat'] : 0,
                'lng' => isset( $p['point_lng'] ) ? (float) $p['point_lng'] : 0,
                'description' => isset( $p['point_description'] ) ? $p['point_description'] : '',
                'icon' => isset( $p['point_icon']['url'] ) ? $p['point_icon']['url'] : '',
            ];
        }

        // Output wrapper and map container
        ?>
        <div class="mpm-map-wrapper">
            <div id="<?php echo esc_attr( $map_id ); ?>" class="mpm-map"></div>
        </div>

        <script>
        (function(){
            // Wait until Leaflet is available
            function initMap() {
                if ( typeof L === 'undefined' ) {
                    // Try again a bit later
                    setTimeout(initMap, 50);
                    return;
                }

                // Map center and zoom from widget settings
                var center = [<?php echo esc_js( $center_lat ); ?>, <?php echo esc_js( $center_lng ); ?>];
                var zoom = <?php echo (int) $zoom; ?>;
                var map = L.map('<?php echo esc_js( $map_id ); ?>').setView(center, zoom);

                // Use Google tile layer (like your example). Note: some providers require terms of use compliance.
                L.tileLayer('https://mt1.google.com/vt/lyrs=r&x={x}&y={y}&z={z}', {
                    maxZoom: 22,
                    detectRetina: true,
                    attribution: '&copy; <a href="https://www.google.com/maps">Google Maps</a>'
                }).addTo(map);

                // Points data injected by PHP
                var points = <?php echo wp_json_encode( $js_points ); ?>;

                // Default small icon
                var defaultIcon = L.icon({
                    iconUrl: 'https://upload.wikimedia.org/wikipedia/commons/e/ed/Map_pin_icon.svg',
                    iconSize: [18, 27],
                    iconAnchor: [9, 27],
                    popupAnchor: [0, -24]
                });

                // Function to create icon (fallback to default)
                function createIcon(url) {
                    if ( url ) {
                        return L.icon({
                            iconUrl: url,
                            iconSize: [32, 48],
                            iconAnchor: [16, 48],
                            popupAnchor: [0, -44]
                        });
                    }
                    return defaultIcon;
                }

                // Add markers
                for ( var i = 0; i < points.length; i++ ) {
                    var p = points[i];
                    if ( typeof p.lat !== 'number' || typeof p.lng !== 'number' ) {
                        continue;
                    }

                    var marker = L.marker([ p.lat, p.lng ], { icon: createIcon(p.icon) }).addTo(map);

                    // Build popup content
                    var popupHtml = '';
                    if ( p.title ) {
                        popupHtml += '<p class=\"mpm-popup-title\">' + escapeHtml(p.title) + '</p>';
                    }
                    if ( p.description ) {
                        // description may contain HTML (user input via WYSIWYG). To be safe we allow it but strip script tags
                        var desc = sanitizeDescription(p.description);
                        popupHtml += '<div class=\"mpm-popup-desc\">' + desc + '</div>';
                    }
                    if ( p.icon ) {
                        popupHtml += '<img class=\"mpm-marker-icon\" src=\"' + escapeHtmlAttr(p.icon) + '\" alt=\"' + escapeHtmlAttr(p.title) + '\"/>';
                    }

                    marker.bindPopup(popupHtml);
                }

                // Helpers
                function escapeHtml ( str ) {
                    if (!str) return '';
                    return String(str).replace(/[&<>"'\/]/g, function (s) {
                        var entityMap = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;', \"'\": '&#39;', '/': '&#x2F;' };
                        return entityMap[s];
                    });
                }

                function escapeHtmlAttr ( str ) {
                    return escapeHtml(str);
                }

                function sanitizeDescription(html) {
                    if (!html) return '';
                    // remove script tags
                    return html.replace(/<script[\s\S]*?>[\s\S]*?<\/script>/gi, '');
                }
            }

            // Start initialization (ensures Leaflet is loaded first)
            initMap();
        })();
        </script>
        <?php
    }

}
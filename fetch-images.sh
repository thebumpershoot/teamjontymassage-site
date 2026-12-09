#!/bin/sh
# Downloads the current site images into assets/img so the static site no longer depends on WordPress.
set -e
mkdir -p assets/img
B="https://teamjontymassage.com/wp-content/uploads"
dl() { curl -fsSL "$1" -o "assets/img/$2" && echo "saved $2"; }
dl "$B/2024/03/Team-Jonty-Logo-1.png" logo-white.png
dl "$B/2024/03/Team-Jonty-FAVICON.png" favicon.png
dl "$B/elementor/thumbs/Steve-Sports-Massage-Team-Jonty-Massage-r4chzg6vf0iacuoz0wtirby3hi1he7uk6avra61cio.jpg" steve-sports-massage-abingdon.jpg
dl "$B/elementor/thumbs/FHT-Logo-1-r4285t80sa7fawg84f73k1tto6v2tojb654ia4f5uk.png" fht-logo.png
dl "$B/elementor/thumbs/itecqualifiedlogo-rrcrlec9e9q3d6y3i1ms02z6cyc2h34hradc1gxvsy.png" itec-logo.png
dl "$B/2026/08/Footballers-Training-at-Golden-Hour-%E2%80%94-Team-Jonty-Massage.jpg" footballers-training-golden-hour.jpg
dl "$B/2026/08/Oxfordshire-Runner-on-Riverside-Path-%E2%80%94-Team-Jonty-Massage.jpg" oxfordshire-runner-riverside.jpg
dl "$B/2026/08/Abingdon-Athletes-Post-Training-%E2%80%94-Team-Jonty-Massage.jpg" abingdon-athletes-post-training.jpg
dl "$B/2026/08/Swimmer-at-White-Horse-Leisure-Centre-%E2%80%94-Team-Jonty-Massage.jpg" swimmer-white-horse-leisure.jpg
dl "$B/2026/08/Footballers-After-Training-at-Golden-Hour-%E2%80%94-Team-Jonty-Massage.jpg" footballers-after-training.jpg

#!/usr/bin/env python

#==================================================================================================
# Made with Open Code (AI) for the world
# This Script isn't used anymore but if you need to manually test Wake on Lan or want to do things
# manually for some reason you can still use it.
#
# Credit: The template for this script comes from the YouTube channel @Apfelcast -
# thank you for the great explanation!
#   https://www.youtube.com/watch?v=TsPg7UEmrZk&list=PLpGiiH-2O3_FRVT8oo3VcFFYU9ce9z1Gn&index=20&pp=iAQBsAgC
#
# Via the Command line (via SSH or locally) type in:
# python3 scripts/startup.py <broadcast-IP> <MAC address>
#
#  => Example: python3 scripts/startup.py 192.168.1.255 AA:BB:CC:DD:EE:FF
#==================================================================================================

import socket
import sys

if len(sys.argv) < 3:
    print("Usage: wakeonlan.py <ADR> <MAC>     (example: 192.168.1.255 00:11:22:33:44:55)")
    sys.exit(1)

mac = sys.argv[2]
data = 'FF' * 6 + mac.replace(':', '') * 16
sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
sock.setsockopt(socket.SOL_SOCKET, socket.SO_BROADCAST, 1)
sock.sendto(bytes.fromhex(data), (sys.argv[1], 9))

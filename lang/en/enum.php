<?php

return [
    // Shipment status
    'CREATED' => 'Created', 'BOOKED' => 'Booked', 'PICKED_UP' => 'Picked up', 'IN_TRANSIT' => 'In transit',
    'DELIVERED' => 'Delivered', 'CANCELLED' => 'Cancelled',
    // Transport mode
    'SEA' => 'Sea', 'AIR' => 'Air', 'LAND' => 'Land',
    // Severity
    'LOW' => 'Low', 'MEDIUM' => 'Medium', 'HIGH' => 'High',
    // Exception status
    'OPEN' => 'Open', 'INVESTIGATING' => 'Investigating', 'RESOLVED' => 'Resolved',
    // Exception types
    'CUSTOMS_HOLD' => 'Customs hold', 'WEATHER_DELAY' => 'Weather delay', 'PORT_CONGESTION' => 'Port congestion',
    'DAMAGED' => 'Damaged', 'MISROUTED' => 'Misrouted', 'DOCUMENTATION_ISSUE' => 'Documentation issue',
    // Tracking milestones
    'LOCATION_UPDATE' => 'Location update', 'DEPARTED_PORT' => 'Departed port', 'ARRIVED_PORT' => 'Arrived at port',
    'CUSTOMS_CLEARED' => 'Customs cleared',
    // Delay badges
    'DELAYED' => 'Delayed', 'ON_TIME' => 'On time',
    // Roles
    'admin' => 'Administrator', 'operator' => 'Operator', 'customer' => 'Customer',
    // Location types
    'PORT' => 'Port', 'AIRPORT' => 'Airport', 'WAREHOUSE' => 'Warehouse', 'CITY' => 'City',
    // Notification types
    'STATUS' => 'Status update', 'DELAY' => 'Delay', 'DELAY_ALERT' => 'Delay alert', 'EXCEPTION' => 'Exception',
    'PENDING' => 'Pending',
    'ACCEPTED' => 'Accepted',
    'REJECTED' => 'Rejected',
    'REQUEST' => 'Request',
    'PROCESSING' => 'In process',
    'AWAITING_DEPARTURE' => 'Not departed yet', 'DEPARTED' => 'Departed', 'ARRIVED_TRANSIT' => 'Arrived at transit point', 'ARRIVED_DESTINATION' => 'Arrived at destination',
    'AT_AIRPORT' => 'At the airport', 'AT_SORTING_CENTER' => 'At the sorting center', 'EN_ROUTE' => 'On the way',
    'HELD' => 'Held due to a problem', 'OUT_FOR_DELIVERY' => 'Out for delivery',
];

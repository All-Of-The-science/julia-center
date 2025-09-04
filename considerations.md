# in phase 3F
⚠️ Design Considerations:

The related_id field is flexible and can reference different entities based on type
The is_read field allows tracking of read/unread notifications
Multiple indexes are created for efficient querying

# in phase 3G
⚠️ Design Considerations:

The setting_value field uses TEXT to accommodate various data types (strings, numbers, JSON)
The updated_by field tracks which manager modified settings
Settings can be easily extended by adding new key-value pairs
Default values are provided for immediate platform functionality



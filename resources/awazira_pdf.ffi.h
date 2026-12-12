/* Generated from src/Awazira.Pdf.Native/include/awazira_pdf.h by bindings/php/tools/generate-ffi-header.php. Do not edit. */
typedef struct awz_template awz_template;
typedef struct awz_document awz_document;
typedef struct awz_builder awz_builder;
typedef struct awz_page awz_page;
typedef struct awz_elem awz_elem;
typedef struct awz_signing_batch awz_signing_batch;
typedef struct awz_ades_signing awz_ades_signing;
typedef enum awz_status {
    AWZ_OK = 0,
    AWZ_ERROR_INVALID_ARGUMENT = 1,
    AWZ_ERROR_INVALID_HANDLE = 2,
    AWZ_ERROR_PDF = 3,
    AWZ_ERROR_TEMPLATE = 4,
    AWZ_ERROR_DATA = 5,
    AWZ_ERROR_NOT_FOUND = 6,
    AWZ_ERROR_IO = 7,
    AWZ_ERROR_LAYOUT = 8,
    AWZ_ERROR_OUT_OF_MEMORY = 9,
    AWZ_ERROR_WRONG_HANDLE_KIND = 10,
    AWZ_ERROR_CONFORMANCE = 11,
    AWZ_ERROR_ENCRYPTION = 12,
    AWZ_ERROR_SIGNATURE = 13,
    AWZ_ERROR_LICENSE = 14,
    AWZ_ERROR_UNSUPPORTED = 15,
    AWZ_ERROR_INTERNAL = 100,
} awz_status;
typedef enum awz_ades_format {
    AWZ_ADES_XADES = 0,
    AWZ_ADES_CADES = 1,
} awz_ades_format;
typedef enum awz_xades_profile {
    AWZ_XADES_GENERIC = 0,
    AWZ_XADES_UBL = 1,
    AWZ_XADES_FACTURAE = 2,
    AWZ_XADES_FATTURAPA = 3,
} awz_xades_profile;
typedef enum awz_page_size {
    AWZ_PAGE_A0 = 0,
    AWZ_PAGE_A1 = 1,
    AWZ_PAGE_A2 = 2,
    AWZ_PAGE_A3 = 3,
    AWZ_PAGE_A4 = 4,
    AWZ_PAGE_A5 = 5,
    AWZ_PAGE_A6 = 6,
    AWZ_PAGE_B4 = 7,
    AWZ_PAGE_B5 = 8,
    AWZ_PAGE_LETTER = 9,
    AWZ_PAGE_LEGAL = 10,
    AWZ_PAGE_TABLOID = 11,
} awz_page_size;
typedef enum awz_align {
    AWZ_ALIGN_DEFAULT = 0,
    AWZ_ALIGN_LEFT = 1,
    AWZ_ALIGN_CENTER = 2,
    AWZ_ALIGN_RIGHT = 3,
    AWZ_ALIGN_JUSTIFY = 4,
} awz_align;
typedef enum awz_break_to {
    AWZ_BREAK_TO_NEXT = 0,
    AWZ_BREAK_TO_RIGHT = 1,
    AWZ_BREAK_TO_LEFT = 2,
} awz_break_to;
typedef enum awz_valign {
    AWZ_VALIGN_DEFAULT = 0,
    AWZ_VALIGN_TOP = 1,
    AWZ_VALIGN_MIDDLE = 2,
    AWZ_VALIGN_BOTTOM = 3,
} awz_valign;
typedef enum awz_list_style {
    AWZ_LIST_BULLET = 0,
    AWZ_LIST_DECIMAL = 1,
} awz_list_style;
typedef enum awz_table_lines {
    AWZ_LINES_NONE = 0,
    AWZ_LINES_OUTER = 1,
    AWZ_LINES_HEAD = 2,
    AWZ_LINES_ROWS = 4,
    AWZ_LINES_COLUMNS = 8,
    AWZ_LINES_ALL = 15,
} awz_table_lines;
typedef enum awz_style_set {
    AWZ_STYLE_SET_FONT_SIZE = 1,
    AWZ_STYLE_SET_LINE_HEIGHT = 2,
    AWZ_STYLE_SET_BOLD = 4,
    AWZ_STYLE_SET_ITALIC = 8,
    AWZ_STYLE_SET_UNDERLINE = 16,
    AWZ_STYLE_SET_STRIKE = 32,
    AWZ_STYLE_SET_SPACE_BEFORE = 64,
    AWZ_STYLE_SET_SPACE_AFTER = 128,
} awz_style_set;
typedef enum awz_image_set {
    AWZ_IMAGE_SET_WIDTH = 1,
    AWZ_IMAGE_SET_HEIGHT = 2,
} awz_image_set;
typedef enum awz_cell_set {
    AWZ_CELL_SET_SPAN = 1,
    AWZ_CELL_SET_ROW_SPAN = 2,
    AWZ_CELL_SET_BOLD = 4,
    AWZ_CELL_SET_FONT_SIZE = 8,
} awz_cell_set;
typedef enum awz_box_set {
    AWZ_BOX_SET_PADDING = 1,
    AWZ_BOX_SET_STROKE_WIDTH = 2,
    AWZ_BOX_SET_RADIUS = 4,
    AWZ_BOX_SET_SPACE_BEFORE = 8,
    AWZ_BOX_SET_SPACE_AFTER = 16,
} awz_box_set;
typedef enum awz_page_set {
    AWZ_PAGE_SET_WIDTH = 1,
    AWZ_PAGE_SET_HEIGHT = 2,
    AWZ_PAGE_SET_LANDSCAPE = 4,
    AWZ_PAGE_SET_MARGINS = 8,
} awz_page_set;
typedef enum awz_row_set {
    AWZ_ROW_SET_GAP = 1,
} awz_row_set;
typedef enum awz_table_set {
    AWZ_TABLE_SET_LINES = 1,
    AWZ_TABLE_SET_LINE_WIDTH = 2,
    AWZ_TABLE_SET_PADDING = 4,
    AWZ_TABLE_SET_SPACE_BEFORE = 8,
    AWZ_TABLE_SET_SPACE_AFTER = 16,
} awz_table_set;
typedef enum awz_list_set {
    AWZ_LIST_SET_START = 1,
    AWZ_LIST_SET_INDENT = 2,
} awz_list_set;
typedef enum awz_border_style {
    AWZ_BORDER_SOLID = 0,
    AWZ_BORDER_DASHED = 1,
    AWZ_BORDER_DOTTED = 2,
    AWZ_BORDER_DOUBLE = 3,
    AWZ_BORDER_GROOVE = 4,
    AWZ_BORDER_RIDGE = 5,
    AWZ_BORDER_INSET = 6,
    AWZ_BORDER_OUTSET = 7,
} awz_border_style;
typedef enum awz_columns_set {
    AWZ_COLUMNS_SET_GAP = 1,
    AWZ_COLUMNS_SET_RULE_WIDTH = 2,
} awz_columns_set;
typedef enum awz_einvoice_profile {
    AWZ_EINVOICE_AUTO = 0,
    AWZ_EINVOICE_MINIMUM = 1,
    AWZ_EINVOICE_BASIC_WL = 2,
    AWZ_EINVOICE_BASIC = 3,
    AWZ_EINVOICE_EN16931 = 4,
    AWZ_EINVOICE_EXTENDED = 5,
    AWZ_EINVOICE_XRECHNUNG = 6,
    AWZ_EINVOICE_PEPPOL = 7,
} awz_einvoice_profile;
typedef enum awz_einvoice_syntax {
    AWZ_EINVOICE_SYNTAX_CII = 0,
    AWZ_EINVOICE_SYNTAX_UBL = 1,
    AWZ_EINVOICE_SYNTAX_EBINTERFACE = 2,
} awz_einvoice_syntax;
typedef enum awz_gradient {
    AWZ_GRADIENT_NONE = 0,
    AWZ_GRADIENT_LINEAR = 1,
    AWZ_GRADIENT_RADIAL = 2,
} awz_gradient;
typedef enum awz_paint_set {
    AWZ_PAINT_SET_OPACITY = 1,
} awz_paint_set;
typedef enum awz_chart_set {
    AWZ_CHART_SET_VALUE_MIN = 1,
    AWZ_CHART_SET_VALUE_MAX = 2,
} awz_chart_set;
typedef enum awz_toc_set {
    AWZ_TOC_SET_LEADERS = 1,
    AWZ_TOC_SET_LINKS = 2,
} awz_toc_set;
typedef enum awz_stamp_position {
    AWZ_STAMP_CENTER = 0,
    AWZ_STAMP_TOP_LEFT = 1,
    AWZ_STAMP_TOP_CENTER = 2,
    AWZ_STAMP_TOP_RIGHT = 3,
    AWZ_STAMP_MIDDLE_LEFT = 4,
    AWZ_STAMP_MIDDLE_RIGHT = 5,
    AWZ_STAMP_BOTTOM_LEFT = 6,
    AWZ_STAMP_BOTTOM_CENTER = 7,
    AWZ_STAMP_BOTTOM_RIGHT = 8,
} awz_stamp_position;
typedef enum awz_stamp_set {
    AWZ_STAMP_SET_OPACITY = 1,
    AWZ_STAMP_SET_MARGINS = 2,
} awz_stamp_set;
typedef enum awz_text_shaper {
    AWZ_TEXT_SHAPER_MANAGED = 0,
    AWZ_TEXT_SHAPER_HARFBUZZ = 1,
} awz_text_shaper;
typedef enum awz_field_conflict {
    AWZ_FIELD_CONFLICT_RENAME = 0,
    AWZ_FIELD_CONFLICT_MERGE = 1,
    AWZ_FIELD_CONFLICT_DROP = 2,
    AWZ_FIELD_CONFLICT_FAIL = 3,
} awz_field_conflict;
typedef enum awz_link_policy {
    AWZ_LINKS_KEEP_WHERE_TARGET_COPIED = 0,
    AWZ_LINKS_DROP_PAGE_LINKS = 1,
} awz_link_policy;
typedef enum awz_layer_policy {
    AWZ_LAYERS_MERGE_BY_NAME = 0,
    AWZ_LAYERS_KEEP_SEPARATE = 1,
} awz_layer_policy;
typedef enum awz_structure_policy {
    AWZ_STRUCTURE_COPY = 0,
    AWZ_STRUCTURE_DROP = 1,
} awz_structure_policy;
typedef enum awz_attachment_merge {
    AWZ_ATTACHMENTS_RENAME_DUPLICATES = 0,
    AWZ_ATTACHMENTS_KEEP_EXISTING = 1,
    AWZ_ATTACHMENTS_REPLACE_EXISTING = 2,
    AWZ_ATTACHMENTS_DROP = 3,
} awz_attachment_merge;
typedef enum awz_attachment_preset {
    AWZ_ATTACHMENT_PRESET_NONE = 0,
    AWZ_ATTACHMENT_PRESET_ORIGINAL_EMAIL = 1,
    AWZ_ATTACHMENT_PRESET_SOURCE_DATA = 2,
    AWZ_ATTACHMENT_PRESET_SIGNED_EVIDENCE = 3,
    AWZ_ATTACHMENT_PRESET_EINVOICE = 4,
} awz_attachment_preset;
typedef enum awz_relationship {
    AWZ_RELATIONSHIP_UNSPECIFIED = 0,
    AWZ_RELATIONSHIP_SOURCE = 1,
    AWZ_RELATIONSHIP_DATA = 2,
    AWZ_RELATIONSHIP_ALTERNATIVE = 3,
    AWZ_RELATIONSHIP_SUPPLEMENT = 4,
    AWZ_RELATIONSHIP_ENCRYPTED_PAYLOAD = 5,
    AWZ_RELATIONSHIP_FORM_DATA = 6,
    AWZ_RELATIONSHIP_SCHEMA = 7,
} awz_relationship;
typedef enum awz_attachment_icon {
    AWZ_ATTACHMENT_ICON_PUSH_PIN = 0,
    AWZ_ATTACHMENT_ICON_PAPERCLIP = 1,
    AWZ_ATTACHMENT_ICON_GRAPH = 2,
    AWZ_ATTACHMENT_ICON_TAG = 3,
} awz_attachment_icon;
typedef enum awz_attachment_set {
    AWZ_ATTACHMENT_SET_PAGE = 1,
} awz_attachment_set;
typedef enum awz_optimize_preset {
    AWZ_OPTIMIZE_PRESET_DEFAULT = 0,
    AWZ_OPTIMIZE_PRESET_LOSSLESS = 1,
    AWZ_OPTIMIZE_PRESET_SCREEN = 2,
    AWZ_OPTIMIZE_PRESET_SMALLEST = 3,
} awz_optimize_preset;
typedef enum awz_optimize_step {
    AWZ_OPTIMIZE_STEP_REMOVE_UNUSED_OBJECTS = 1,
    AWZ_OPTIMIZE_STEP_OBJECT_STREAMS = 2,
    AWZ_OPTIMIZE_STEP_RECOMPRESS_STREAMS = 4,
    AWZ_OPTIMIZE_STEP_REMOVE_DUPLICATES = 8,
    AWZ_OPTIMIZE_STEP_MERGE_FONT_SUBSETS = 16,
    AWZ_OPTIMIZE_STEP_REMOVE_THUMBNAILS = 32,
    AWZ_OPTIMIZE_STEP_CROP_IMAGES = 64,
    AWZ_OPTIMIZE_STEP_RESAMPLE_IMAGES = 128,
    AWZ_OPTIMIZE_STEP_JPEG_IMAGES = 256,
    AWZ_OPTIMIZE_STEP_REMOVE_METADATA = 512,
} awz_optimize_step;
typedef enum awz_permission {
    AWZ_PERMISSION_PRINT = 4,
    AWZ_PERMISSION_MODIFY = 8,
    AWZ_PERMISSION_COPY = 16,
    AWZ_PERMISSION_ANNOTATE = 32,
    AWZ_PERMISSION_FILL_FORMS = 256,
    AWZ_PERMISSION_COPY_FOR_ACCESSIBILITY = 512,
    AWZ_PERMISSION_ASSEMBLE = 1024,
    AWZ_PERMISSION_PRINT_HIGH_QUALITY = 2048,
    AWZ_PERMISSION_ALL = 3900,
} awz_permission;
typedef enum awz_encryption_set {
    AWZ_ENCRYPTION_SET_PERMISSIONS = 1,
} awz_encryption_set;
typedef enum awz_pades_level {
    AWZ_PADES_BASELINE_B = 0,
    AWZ_PADES_BASELINE_T = 1,
    AWZ_PADES_BASELINE_LT = 2,
    AWZ_PADES_BASELINE_LTA = 3,
} awz_pades_level;
typedef enum awz_certification {
    AWZ_CERTIFY_NONE = 0,
    AWZ_CERTIFY_NO_CHANGES = 1,
    AWZ_CERTIFY_FORM_FILLING = 2,
    AWZ_CERTIFY_FORM_FILLING_AND_ANNOTATIONS = 3,
} awz_certification;
typedef enum awz_key_transport {
    AWZ_KEY_TRANSPORT_RSA_PKCS1 = 0,
    AWZ_KEY_TRANSPORT_RSA_OAEP_SHA256 = 1,
} awz_key_transport;
typedef enum awz_recipient_set {
    AWZ_RECIPIENT_SET_PERMISSIONS = 1,
} awz_recipient_set;
typedef enum awz_hash_algorithm {
    AWZ_HASH_SHA256 = 0,
    AWZ_HASH_SHA384 = 1,
    AWZ_HASH_SHA512 = 2,
} awz_hash_algorithm;
typedef enum awz_template_set {
    AWZ_TEMPLATE_SET_MAX_DATA_URI_BYTES = 1,
} awz_template_set;
typedef struct awz_signature_policy {
    size_t size;
    const char* identifier;
    const char* digest_algorithm;
    const uint8_t* digest;
    size_t digest_length;
    const char* description;
} awz_signature_policy;
typedef struct awz_ades_options {
    size_t size;
    awz_xades_profile profile;
    int32_t detached;
    const char* claimed_role;
    const char* signature_id;
    const awz_signature_policy* policy;
} awz_ades_options;
typedef struct awz_trust_anchor {
    size_t size;
    const uint8_t* certificate;
    size_t certificate_length;
    const char* jurisdiction;
    int32_t trust_only;
    int32_t requires_qc_statement;
    const char* name;
    const char* service_type;
} awz_trust_anchor;
typedef struct awz_trusted_list {
    size_t size;
    const uint8_t* xml;
    size_t xml_length;
    const uint8_t* signing_certificates;
    size_t signing_certificates_length;
} awz_trusted_list;
typedef struct awz_ades_verify_options {
    size_t size;
    const uint8_t* trusted_roots;
    size_t trusted_roots_length;
    const awz_trust_anchor* trust_anchors;
    size_t trust_anchor_count;
    const awz_trusted_list* trusted_lists;
    size_t trusted_list_count;
    const char* validation_time;
    int32_t skip_chain;
    int32_t allow_certificate_downloads;
    int32_t reject_weak_algorithms;
    int32_t require_qualified_certificate;
    const uint8_t* detached_content;
    size_t detached_content_length;
    const char* required_certificate_policies;
    const uint8_t* extra_certificates;
    size_t extra_certificates_length;
    int32_t max_signatures;
    const awz_signature_policy* known_policies;
    size_t known_policy_count;
} awz_ades_verify_options;
typedef struct awz_builder_info {
    size_t size;
    const char* title;
    const char* author;
    const char* subject;
    const char* keywords;
    const char* creator;
    const char* lang;
} awz_builder_info;
typedef struct awz_text_style {
    size_t size;
    uint32_t set;
    const char* font;
    double font_size;
    const char* color;
    double line_height;
    int32_t bold;
    int32_t italic;
    int32_t underline;
    int32_t strike;
    awz_align align;
    double space_before;
    double space_after;
} awz_text_style;
typedef struct awz_image_options {
    size_t size;
    uint32_t set;
    double width;
    double height;
    awz_align align;
    const char* alt;
} awz_image_options;
typedef struct awz_cell_options {
    size_t size;
    uint32_t set;
    int32_t span;
    int32_t row_span;
    awz_align align;
    awz_valign vertical;
    const char* fill;
    int32_t bold;
    double font_size;
    const char* color;
} awz_cell_options;
typedef struct awz_box_options {
    size_t size;
    uint32_t set;
    double padding;
    const char* fill;
    const char* stroke;
    double stroke_width;
    double radius;
    double space_before;
    double space_after;
} awz_box_options;
typedef struct awz_font_options {
    size_t size;
    int32_t bold;
    int32_t italic;
    int32_t face_index;
    int32_t reserved;
} awz_font_options;
typedef struct awz_page_options {
    size_t size;
    uint32_t set;
    double width;
    double height;
    int32_t landscape;
    double margin_top;
    double margin_right;
    double margin_bottom;
    double margin_left;
} awz_page_options;
typedef struct awz_row_options {
    size_t size;
    uint32_t set;
    const char* tracks;
    double gap;
} awz_row_options;
typedef struct awz_table_options {
    size_t size;
    uint32_t set;
    const char* tracks;
    const awz_align* column_align;
    int32_t lines;
    const char* line_color;
    double line_width;
    double padding_horizontal;
    double padding_vertical;
    const char* zebra;
    double space_before;
    double space_after;
    int32_t head;
    int32_t foot;
} awz_table_options;
typedef struct awz_columns_options {
    size_t size;
    uint32_t set;
    double gap;
    int32_t fill_in_order;
    const char* rule_color;
    double rule_width;
    awz_border_style rule_style;
    int32_t vertical_justify;
} awz_columns_options;
typedef struct awz_list_options {
    size_t size;
    uint32_t set;
    int32_t start;
    double indent;
} awz_list_options;
typedef struct awz_font_replacement {
    size_t size;
    const char* name;
    const uint8_t* font;
    size_t font_length;
} awz_font_replacement;
typedef struct awz_xmp_property {
    size_t size;
    const char* namespace_uri;
    const char* prefix;
    const char* name;
    const char* value;
} awz_xmp_property;
typedef struct awz_conformance_options {
    size_t size;
    const char* pdfa;
    const char* pdfua;
    const uint8_t* fallback_font;
    size_t fallback_font_length;
    const char* language;
    const char* title;
    int32_t remove_forbidden_attachments;
    int32_t report_only;
    const awz_font_replacement* fonts;
    size_t font_count;
    const char* pdfx;
    const uint8_t* output_profile;
    size_t output_profile_length;
    const char* output_condition_identifier;
    const char* output_condition;
    int32_t ignore_font_embedding_restrictions;
    const char* modification_date;
    const awz_xmp_property* xmp_properties;
    size_t xmp_property_count;
} awz_conformance_options;
typedef struct awz_validate_options {
    size_t size;
    int32_t recommendations;
    int32_t reserved;
} awz_validate_options;
typedef struct awz_paint {
    size_t size;
    uint32_t set;
    const char* fill;
    const char* fill_to;
    awz_gradient gradient;
    double gradient_angle;
    const char* stroke;
    double stroke_width;
    int32_t even_odd;
    double opacity;
} awz_paint;
typedef struct awz_chart_options {
    size_t size;
    uint32_t set;
    const char* title;
    const char* alt;
    int32_t data_table;
    double value_min;
    double value_max;
} awz_chart_options;
typedef struct awz_toc_options {
    size_t size;
    uint32_t set;
    int32_t depth;
    const char* title;
    int32_t leaders;
    int32_t links;
} awz_toc_options;
typedef struct awz_stamp_options {
    size_t size;
    uint32_t set;
    awz_stamp_position position;
    const char* font;
    double font_size;
    const char* color;
    double opacity;
    double rotation;
    double margin_x;
    double margin_y;
    int32_t behind;
} awz_stamp_options;
typedef struct awz_import_options {
    size_t size;
    awz_field_conflict form_fields;
    awz_link_policy links;
    awz_layer_policy layers;
    awz_structure_policy structure;
    awz_attachment_merge attachments;
    int32_t drop_annotations;
    int32_t separate_resources;
    int32_t drop_bookmarks;
    int32_t drop_named_destinations;
    int32_t reserved;
} awz_import_options;
typedef struct awz_attachment_options {
    size_t size;
    uint32_t set;
    awz_attachment_preset preset;
    awz_einvoice_profile einvoice_profile;
    awz_relationship relationship;
    const char* mime_type;
    const char* description;
    const char* folder;
    int32_t page;
    awz_attachment_icon icon;
    double x;
    double y;
    double width;
    double height;
} awz_attachment_options;
typedef struct awz_optimize_options {
    size_t size;
    awz_optimize_preset preset;
    uint32_t steps_on;
    uint32_t steps_off;
    int32_t jpeg_quality;
    int32_t jpeg_for_screenshots;
    int32_t reserved;
    double image_dpi;
    double image_dpi_threshold;
    double bilevel_dpi;
    double bilevel_dpi_threshold;
} awz_optimize_options;
typedef struct awz_shrink_options {
    size_t size;
    const double* scales;
    int32_t scale_count;
    int32_t minimum_pixels;
    const int32_t* jpeg_qualities;
    int32_t jpeg_quality_count;
    int32_t lossless;
    int32_t* out_jpeg_quality;
    const awz_optimize_options* optimize;
    char** out_optimize_report;
} awz_shrink_options;
typedef struct awz_open_options {
    size_t size;
    const char* password;
    const uint8_t* pkcs12;
    size_t pkcs12_length;
    const char* pkcs12_password;
    int32_t allow_legacy_encryption;
} awz_open_options;
typedef struct awz_encryption_options {
    size_t size;
    uint32_t set;
    const char* user_password;
    const char* owner_password;
    uint32_t permissions;
    int32_t plain_metadata;
    int32_t attachments_only;
} awz_encryption_options;
typedef struct awz_signature_options {
    size_t size;
    const uint8_t* pkcs12;
    size_t pkcs12_length;
    const char* pkcs12_path;
    const char* password;
    const uint8_t* certificate;
    size_t certificate_length;
    const uint8_t* private_key;
    size_t private_key_length;
    const uint8_t* chain;
    size_t chain_length;
    const char* field;
    const char* reason;
    const char* location;
    const char* contact_info;
    const char* signer_name;
    const char* signing_time;
    int32_t page;
    double left;
    double bottom;
    double right;
    double top;
    const char* appearance_text;
    awz_pades_level level;
    const char* timestamp_url;
    awz_certification certification;
} awz_signature_options;
typedef struct awz_verify_options {
    size_t size;
    const uint8_t* trusted_roots;
    size_t trusted_roots_length;
    const char* validation_time;
    int32_t skip_chain;
    int32_t allow_certificate_downloads;
    int32_t reject_weak_algorithms;
} awz_verify_options;
typedef struct awz_recipient {
    size_t size;
    uint32_t set;
    uint32_t permissions;
    const uint8_t* certificate;
    size_t certificate_length;
} awz_recipient;
typedef struct awz_recipient_encryption_options {
    size_t size;
    const awz_recipient* recipients;
    size_t recipient_count;
    awz_key_transport key_transport;
    int32_t plain_metadata;
} awz_recipient_encryption_options;
typedef struct awz_external_signer {
    size_t size;
    awz_hash_algorithm hash_algorithm;
    int32_t rsa_pss;
} awz_external_signer;
typedef struct awz_template_resource {
    size_t size;
    const char* reference;
    const uint8_t* data;
    size_t length;
    const char* media_type;
} awz_template_resource;
typedef struct awz_template_options {
    size_t size;
    uint32_t set;
    int32_t files_off;
    const char* base_path;
    int32_t allow_absolute_paths;
    int32_t allow_outside_base_path;
    int32_t allow_urls;
    int32_t allow_http;
    const char* allowed_base_urls;
    size_t max_data_uri_bytes;
    const awz_template_resource* resources;
    size_t resource_count;
    const char* translations;
} awz_template_options;
awz_status awz_xml_sign(const uint8_t* xml, size_t length, const awz_signature_options* options, const awz_ades_options* ades, uint8_t** out_xml, size_t* out_length);
awz_status awz_p7m_sign(const uint8_t* content, size_t length, const awz_signature_options* options, const awz_ades_options* ades, uint8_t** out_p7m, size_t* out_length);
awz_status awz_ades_signing_new(awz_ades_format format, const uint8_t* data, size_t length, const awz_signature_options* options, const awz_ades_options* ades, const awz_external_signer* signer, awz_ades_signing** out_signing);
awz_status awz_ades_signing_hash(awz_ades_signing* signing, uint8_t** out_hash, size_t* out_length);
awz_status awz_ades_signing_finish(awz_ades_signing* signing, const uint8_t* value, size_t length, uint8_t** out_data, size_t* out_length);
void awz_ades_signing_free(awz_ades_signing* signing);
awz_status awz_xml_signatures(const uint8_t* xml, size_t length, const awz_ades_verify_options* options, char** out_json, size_t* out_length);
awz_status awz_p7m_signatures(const uint8_t* p7m, size_t length, const awz_ades_verify_options* options, char** out_json, size_t* out_length);
awz_status awz_bridge_call(const char* operation, const char* request_json, const uint8_t* pdf, size_t pdf_length, uint8_t** out_data, size_t* out_data_length, char** out_text, size_t* out_text_length, char** out_error);
awz_status awz_einvoice_convert_xml(const uint8_t* xml, size_t length, awz_einvoice_profile profile, awz_einvoice_syntax syntax, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_convert_xml_profile(const uint8_t* xml, size_t length, const char* profile, const char* profiles_json, awz_einvoice_syntax syntax, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_profiles(char** out_json, size_t* out_length);
awz_status awz_einvoice_read_xml(const uint8_t* xml, size_t length, const char* profiles_json, char** out_json, size_t* out_length);
awz_status awz_einvoice_validate_xml(const uint8_t* xml, size_t length, const char* profiles_json, char** out_json, size_t* out_length);
awz_status awz_einvoice_write_json(const char* json, awz_einvoice_profile profile, awz_einvoice_syntax syntax, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_validate_json(const char* json, awz_einvoice_profile profile, char** out_json, size_t* out_length);
awz_status awz_einvoice_write_json_profile(const char* json, const char* profile_id, const char* profiles_json, awz_einvoice_syntax syntax, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_validate_json_profile(const char* json, const char* profile_id, const char* profiles_json, const char* rule_packs_json, const char* pins, const char* date, char** out_json, size_t* out_length);
awz_status awz_einvoice_report_xml(const uint8_t* xml, size_t length, const char* profiles_json, const char* language, char** out_json, size_t* out_length);
awz_status awz_einvoice_report_pdf(const uint8_t* xml, size_t length, const char* profiles_json, const char* language, const uint8_t* font, size_t font_length, const char* pdfa, uint8_t** out_pdf, size_t* out_length);
awz_status awz_einvoice_convert_xml_report(const uint8_t* xml, size_t length, const char* profile, const char* profiles_json, awz_einvoice_syntax syntax, const char* language, int32_t fail_on_loss, uint8_t** out_xml, size_t* out_xml_length, char** out_json, size_t* out_json_length);
awz_status awz_einvoice_rule_packs(char** out_json, size_t* out_length);
awz_status awz_einvoice_validate_xml_rule_packs(const uint8_t* xml, size_t length, const char* profiles_json, const char* rule_packs_json, const char* pins, const char* date, char** out_json, size_t* out_length);
awz_status awz_einvoice_report_xml_rule_packs(const uint8_t* xml, size_t length, const char* profiles_json, const char* rule_packs_json, const char* pins, const char* date, const char* language, char** out_json, size_t* out_length);
awz_status awz_einvoice_convert_xml_report_rule_packs(const uint8_t* xml, size_t length, const char* profile, const char* profiles_json, const char* rule_packs_json, const char* pins, const char* date, awz_einvoice_syntax syntax, const char* language, int32_t fail_on_loss, uint8_t** out_xml, size_t* out_xml_length, char** out_json, size_t* out_json_length);
awz_status awz_einvoice_germany_check(const char* invoice_json, const char* language, char** out_json, size_t* out_length);
awz_status awz_einvoice_germany_partial_payments(const char* invoice_json, const char* payments_json, char** out_json, size_t* out_length);
awz_status awz_einvoice_germany_gross_prices(const char* invoice_json, const char* items_json, char** out_json, size_t* out_length);
awz_status awz_einvoice_france_ereporting_transactions(const char* header_json, const char* invoices_json, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_france_ereporting_payments(const char* header_json, const char* payments_json, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_france_ereporting_check(const uint8_t* xml, size_t length, const char* language, char** out_json, size_t* out_length);
awz_status awz_einvoice_facturae_write(const char* invoice_json, const char* options_json, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_facturae_read(const uint8_t* xml, size_t length, char** out_json, size_t* out_length);
awz_status awz_einvoice_portugal_read(const uint8_t* pdf, size_t length, char** out_json, size_t* out_length);
awz_status awz_einvoice_portugal_compare(const char* invoice_json, const char* qr_payload, char** out_json, size_t* out_length);
awz_status awz_industrial_pdf(const char* kind, const char* data_json, const char* options_json, uint8_t** out_pdf, size_t* out_length);
awz_status awz_einvoice_status_read(const uint8_t* xml, size_t length, char** out_json, size_t* out_length);
awz_status awz_einvoice_status_read_all(const uint8_t* xml, size_t length, char** out_json, size_t* out_length);
awz_status awz_einvoice_status_write(const char* json, const char* syntax, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_status_write_all(const char* json, const char* syntax, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_status_convert(const uint8_t* xml, size_t length, const char* syntax, const char* language, uint8_t** out_xml, size_t* out_xml_length, char** out_json, size_t* out_json_length);
awz_status awz_einvoice_status_read_answer(const uint8_t* xml, size_t length, char** out_json, size_t* out_length);
awz_status awz_einvoice_status_write_spfe_header(const char* json, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_view_pdf(const uint8_t* xml, size_t length, awz_template* tmpl, const char* options_json, const uint8_t* font, size_t font_length, uint8_t** out_pdf, size_t* out_length);
awz_status awz_einvoice_view_html(const uint8_t* xml, size_t length, const char* options_json, char** out_html, size_t* out_length);
awz_status awz_einvoice_view_data(const uint8_t* xml, size_t length, const char* options_json, char** out_json, size_t* out_length);
uint32_t awz_abi_version(void);
const char* awz_version(void);
const char* awz_last_error_message(void);
const char* awz_status_name(awz_status status);
void awz_free(void* block);
size_t awz_live_handle_count(void);
awz_status awz_license_register(const uint8_t* licence, size_t length);
awz_status awz_license_status(char** out_json, size_t* out_length);
awz_status awz_license_register_app_id(const char* app_id, char** out_json, size_t* out_length);
awz_status awz_license_import_replacement(const char* app_id, const uint8_t* licence, size_t length, char** out_json, size_t* out_length);
awz_status awz_einvoice_national_write(const char* format, const char* invoice_json, const char* options_json, uint8_t** out_xml, size_t* out_xml_length, char** out_report, size_t* out_report_length);
awz_status awz_einvoice_national_read(const char* format, const uint8_t* data, size_t length, char** out_json, size_t* out_length);
awz_status awz_payment_code(const char* operation, const char* request_json, const uint8_t* data, size_t data_length, char** out_json, size_t* out_length);
awz_status awz_ksef_signing_input(const char* request_json, const uint8_t* data, size_t data_length, uint8_t** out_input, size_t* out_input_length);
awz_status awz_ksef_certificate_url(const char* request_json, const uint8_t* data, size_t data_length, const uint8_t* signature, size_t signature_length, char** out_json, size_t* out_length);
awz_status awz_einvoice_envelope_create(const uint8_t* payload, size_t length, const char* country_c1, char** out_json, size_t* out_length);
awz_status awz_einvoice_envelope_write(const char* envelope_json, const uint8_t* payload, size_t length, const char* content_json, uint8_t** out_xml, size_t* out_length);
awz_status awz_einvoice_envelope_read(const uint8_t* xml, size_t length, const char* language, char** out_json, size_t* out_length);
awz_status awz_einvoice_envelope_check(const char* envelope_json, const uint8_t* payload, size_t length, const char* content_json, const char* language, char** out_json, size_t* out_length);
awz_status awz_einvoice_envelope_read_rule_packs(const uint8_t* xml, size_t length, const char* language, const char* rule_packs_json, const char* pins, const char* date, char** out_json, size_t* out_length);
awz_status awz_einvoice_envelope_check_rule_packs(const char* envelope_json, const uint8_t* payload, size_t length, const char* content_json, const char* language, const char* rule_packs_json, const char* pins, const char* date, char** out_json, size_t* out_length);
awz_status awz_einvoice_participant_check(const char* id, const char* language, char** out_json, size_t* out_length);
awz_status awz_render_with_options(const char* axt, const char* json, const char* culture, const awz_template_options* options, uint8_t** out_pdf, size_t* out_length);
awz_status awz_template_parse(const char* axt, awz_template** out_template);
awz_status awz_template_parse_with_options(const char* axt, const awz_template_options* options, awz_template** out_template);
awz_status awz_template_parse_with_conformance(const char* axt, const awz_conformance_options* options, awz_template** out_template);
void awz_template_free(awz_template* tmpl);
awz_status awz_template_render(awz_template* tmpl, const char* json, const char* culture, uint8_t** out_pdf, size_t* out_length);
awz_status awz_template_render_document(awz_template* tmpl, const char* json, const char* culture, awz_document** out_document);
awz_status awz_render(const char* axt, const char* json, const char* culture, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_conformance(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_validate(awz_document* document, const char* standards, char** out_json, size_t* out_length);
awz_status awz_document_validate_with_options(awz_document* document, const char* standards, const awz_validate_options* options, char** out_json, size_t* out_length);
awz_status awz_document_convert(awz_document* document, const awz_conformance_options* options, uint8_t** out_pdf, size_t* out_length, char** out_report, size_t* out_report_length);
awz_status awz_document_einvoice(awz_document* document, uint8_t** out_xml, size_t* out_xml_length, char** out_json, size_t* out_json_length);
awz_status awz_document_create_einvoice(awz_document* document, const uint8_t* xml, size_t xml_length, awz_einvoice_profile profile, const awz_conformance_options* options, uint8_t** out_pdf, size_t* out_length, char** out_report, size_t* out_report_length);
awz_status awz_document_create_einvoice_profile(awz_document* document, const uint8_t* xml, size_t xml_length, const char* profile, const char* profiles_json, const awz_conformance_options* options, uint8_t** out_pdf, size_t* out_length, char** out_report, size_t* out_report_length);
awz_status awz_document_einvoice_read(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_open(const uint8_t* data, size_t length, awz_document** out_document);
awz_status awz_document_open_file(const char* path, awz_document** out_document);
void awz_document_free(awz_document* document);
awz_status awz_document_page_count(awz_document* document, int32_t* out_count);
awz_status awz_document_extract_text(awz_document* document, int32_t page, char** out_text, size_t* out_length);
awz_status awz_document_form_fields(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_add_text_field(awz_document* document, const char* name, int32_t page, double left, double bottom, double right, double top);
awz_status awz_document_add_check_box(awz_document* document, const char* name, int32_t page, double left, double bottom, double right, double top);
awz_status awz_document_set_field(awz_document* document, const char* name, const char* value);
awz_status awz_document_fill_form(awz_document* document, const char* json, int32_t* out_filled, int32_t* out_unknown);
awz_status awz_document_flatten_form(awz_document* document, int32_t* out_flattened);
awz_status awz_document_save(awz_document* document, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_save_file(awz_document* document, const char* path);
awz_status awz_document_new(awz_document** out_document);
awz_status awz_document_merge(awz_document* const* documents, int32_t count, awz_document** out_document);
awz_status awz_document_extract_pages(awz_document* document, int32_t first, int32_t count, awz_document** out_document);
awz_status awz_document_insert_pages(awz_document* document, int32_t index, awz_document* source, int32_t first, int32_t count);
awz_status awz_document_insert_blank_page(awz_document* document, int32_t index, double width, double height);
awz_status awz_document_remove_pages(awz_document* document, int32_t first, int32_t count);
awz_status awz_document_move_page(awz_document* document, int32_t from, int32_t to);
awz_status awz_document_rotate_page(awz_document* document, int32_t page, int32_t degrees);
awz_status awz_document_page_info(awz_document* document, int32_t page, double* out_width, double* out_height, int32_t* out_rotation);
awz_status awz_document_outline(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_set_outline(awz_document* document, const char* json);
awz_status awz_document_info(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_set_info(awz_document* document, const char* json);
awz_status awz_document_attachments(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_add_attachment(awz_document* document, const char* name, const uint8_t* data, size_t length, const char* mime_type, const char* description);
awz_status awz_document_attachment_data(awz_document* document, const char* name, uint8_t** out_data, size_t* out_length);
awz_status awz_document_remove_attachment(awz_document* document, const char* name);
awz_status awz_document_stamp(awz_document* document, int32_t page, const char* text, const awz_stamp_options* options);
awz_status awz_document_overlay_page(awz_document* document, int32_t page, awz_document* source, int32_t source_page, int32_t behind);
awz_status awz_document_save_optimized(awz_document* document, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_shrink(awz_document* document, size_t max_bytes, uint8_t** out_pdf, size_t* out_length, int32_t* out_reached);
awz_status awz_document_merge_with(awz_document* const* documents, int32_t count, const awz_import_options* options, awz_document** out_document, char** out_report, size_t* out_report_length);
awz_status awz_document_extract_pages_with(awz_document* document, int32_t first, int32_t count, const awz_import_options* options, awz_document** out_document);
awz_status awz_document_insert_pages_with(awz_document* document, int32_t index, awz_document* source, int32_t first, int32_t count, const awz_import_options* options, char** out_report, size_t* out_report_length);
awz_status awz_document_reorder_pages(awz_document* document, const int32_t* order, int32_t count);
awz_status awz_document_outline_parts(awz_document* document, int32_t level, char** out_json, size_t* out_length);
awz_status awz_document_stamp_with_font(awz_document* document, int32_t page, const char* text, const uint8_t* font, size_t font_length, const awz_stamp_options* options);
awz_status awz_document_add_attachment_with(awz_document* document, const char* name, const uint8_t* data, size_t length, const awz_attachment_options* options);
awz_status awz_document_portfolio(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_set_portfolio(awz_document* document, const char* json);
awz_status awz_document_shrink_with(awz_document* document, size_t max_bytes, const awz_shrink_options* options, uint8_t** out_pdf, size_t* out_length, int32_t* out_reached, double* out_scale);
awz_status awz_document_open_with_options(const uint8_t* data, size_t length, const awz_open_options* options, awz_document** out_document);
awz_status awz_document_open_file_with_options(const char* path, const awz_open_options* options, awz_document** out_document);
awz_status awz_document_security(awz_document* document, char** out_json, size_t* out_length);
awz_status awz_document_save_encrypted(awz_document* document, const awz_encryption_options* options, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_save_encrypted_for_recipients(awz_document* document, const awz_recipient_encryption_options* options, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_save_decrypted(awz_document* document, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_sign(awz_document* document, const awz_signature_options* options, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_signatures(awz_document* document, const awz_verify_options* options, char** out_json, size_t* out_length);
awz_status awz_signing_batch_new(const awz_signature_options* options, const awz_external_signer* signer, awz_signing_batch** out_batch);
awz_status awz_signing_batch_add(awz_signing_batch* batch, const uint8_t* data, size_t length);
awz_status awz_signing_batch_prepare(awz_signing_batch* batch, size_t* out_count);
awz_status awz_signing_batch_hash(awz_signing_batch* batch, size_t index, uint8_t** out_hash, size_t* out_length);
awz_status awz_signing_batch_set_signature(awz_signing_batch* batch, size_t index, const uint8_t* value, size_t length);
awz_status awz_signing_batch_finish(awz_signing_batch* batch);
awz_status awz_signing_batch_result(awz_signing_batch* batch, size_t index, uint8_t** out_pdf, size_t* out_length);
void awz_signing_batch_free(awz_signing_batch* batch);
awz_status awz_document_impose(awz_document* document, const char* options_json, uint8_t** out_pdf, size_t* out_length);
awz_status awz_document_compare_text(awz_document* before, awz_document* after, const char* options_json, char** out_json, size_t* out_length, uint8_t** out_report, size_t* out_report_length);
awz_status awz_document_optimize_with(awz_document* document, const awz_optimize_options* options, uint8_t** out_pdf, size_t* out_length, char** out_report, size_t* out_report_length);
awz_status awz_builder_new(awz_builder** out_builder);
void awz_builder_free(awz_builder* builder);
awz_status awz_builder_set_info(awz_builder* builder, const awz_builder_info* info);
awz_status awz_builder_set_base_style(awz_builder* builder, const awz_text_style* style);
awz_status awz_builder_register_font(awz_builder* builder, const char* family, const uint8_t* data, size_t length, const awz_font_options* options);
awz_status awz_builder_register_font_file(awz_builder* builder, const char* family, const char* path, const awz_font_options* options);
awz_status awz_builder_add_page(awz_builder* builder, awz_page_size size, const awz_page_options* options, awz_page** out_page);
awz_status awz_builder_page_count(awz_builder* builder, int32_t* out_count);
awz_status awz_builder_save(awz_builder* builder, uint8_t** out_pdf, size_t* out_length);
awz_status awz_builder_save_file(awz_builder* builder, const char* path);
awz_status awz_builder_to_document(awz_builder* builder, awz_document** out_document);
awz_status awz_page_set_size(awz_page* page, double width, double height);
awz_status awz_page_set_landscape(awz_page* page, int32_t landscape);
awz_status awz_page_set_margins(awz_page* page, double top, double right, double bottom, double left);
awz_status awz_page_content(awz_page* page, awz_elem** out_column);
awz_status awz_page_header(awz_page* page, awz_elem** out_column);
awz_status awz_page_footer(awz_page* page, awz_elem** out_column);
awz_status awz_elem_set_align(awz_elem* elem, awz_align align);
awz_status awz_elem_set_margins(awz_elem* elem, double left, double right);
awz_status awz_column_set_padding(awz_elem* column, double top, double right, double bottom, double left);
awz_status awz_column_add_column(awz_elem* column, awz_elem** out_column);
awz_status awz_column_set_box(awz_elem* column, const awz_box_options* options);
awz_status awz_column_set_keep_together(awz_elem* column, int32_t keep);
awz_status awz_column_add_row(awz_elem* column, const awz_row_options* options, awz_elem** out_row);
awz_status awz_row_set_tracks(awz_elem* row, const char* tracks);
awz_status awz_row_set_gap(awz_elem* row, double gap);
awz_status awz_row_add_column(awz_elem* row, const awz_cell_options* options, awz_elem** out_column);
awz_status awz_row_set_cell_width(awz_elem* row, double width);
awz_status awz_column_add_text(awz_elem* column, const char* text, const awz_text_style* style, awz_elem** out_text);
awz_status awz_column_add_heading(awz_elem* column, int32_t level, const char* text, const awz_text_style* style, awz_elem** out_heading);
awz_status awz_column_add_space(awz_elem* column, double height);
awz_status awz_column_add_page_break(awz_elem* column);
awz_status awz_column_add_page_break_to(awz_elem* column, awz_break_to side, int32_t suppress_master_content);
awz_status awz_column_add_blank_page(awz_elem* column, int32_t suppress_master_content);
awz_status awz_column_add_image(awz_elem* column, const uint8_t* data, size_t length, const awz_image_options* options, awz_elem** out_image);
awz_status awz_column_add_image_file(awz_elem* column, const char* path, const awz_image_options* options, awz_elem** out_image);
awz_status awz_column_add_svg(awz_elem* column, const char* markup, const awz_image_options* options, awz_elem** out_svg);
awz_status awz_column_add_table(awz_elem* column, int32_t columns, const awz_table_options* options, awz_elem** out_table);
awz_status awz_column_add_list(awz_elem* column, awz_list_style style, const awz_list_options* options, awz_elem** out_list);
awz_status awz_column_add_columns(awz_elem* column, int32_t count, const awz_columns_options* options, awz_elem** out_column);
awz_status awz_text_set_style(awz_elem* text, const awz_text_style* style);
awz_status awz_text_set_font(awz_elem* text, const char* family);
awz_status awz_text_set_size(awz_elem* text, double points);
awz_status awz_text_set_bold(awz_elem* text, int32_t bold);
awz_status awz_text_set_italic(awz_elem* text, int32_t italic);
awz_status awz_text_set_color(awz_elem* text, const char* color);
awz_status awz_text_set_line_height(awz_elem* text, double multiple);
awz_status awz_text_set_spacing(awz_elem* text, double before, double after);
awz_status awz_text_append(awz_elem* text, const char* value, const awz_text_style* style);
awz_status awz_text_append_page_number(awz_elem* text);
awz_status awz_text_append_page_count(awz_elem* text);
awz_status awz_table_set_tracks(awz_elem* table, const char* tracks);
awz_status awz_table_set_head_foot(awz_elem* table, int32_t head, int32_t foot);
awz_status awz_table_set_column_align(awz_elem* table, int32_t column, awz_align align);
awz_status awz_table_set_lines(awz_elem* table, int32_t lines, const char* color, double width);
awz_status awz_table_set_padding(awz_elem* table, double horizontal, double vertical);
awz_status awz_table_set_zebra(awz_elem* table, const char* color);
awz_status awz_table_set_spacing(awz_elem* table, double before, double after);
awz_status awz_table_add_cell_text(awz_elem* table, const char* text);
awz_status awz_table_add_cell_styled(awz_elem* table, const char* text, const awz_cell_options* options);
awz_status awz_table_add_cell(awz_elem* table, const awz_cell_options* options, awz_elem** out_column);
awz_status awz_table_set_row_min_height(awz_elem* table, int32_t row, double height);
awz_status awz_table_set_cell_min_height(awz_elem* table, double height);
awz_status awz_table_set_cell_width(awz_elem* table, double width);
awz_status awz_table_end_row(awz_elem* table);
awz_status awz_list_set_start(awz_elem* list, int32_t start);
awz_status awz_list_set_indent(awz_elem* list, double indent);
awz_status awz_list_add_item(awz_elem* list, const char* text, const awz_text_style* style, awz_elem** out_text);
awz_status awz_list_add_item_column(awz_elem* list, awz_elem** out_column);
awz_status awz_builder_set_tagged(awz_builder* builder, int32_t tagged);
awz_status awz_builder_set_tag_cell_paragraphs(awz_builder* builder, int32_t paragraphs);
awz_status awz_builder_set_conformance(awz_builder* builder, const awz_conformance_options* options);
awz_status awz_column_add_canvas(awz_elem* column, double height, const char* alt, awz_elem** out_canvas);
awz_status awz_canvas_move_to(awz_elem* canvas, double x, double y);
awz_status awz_canvas_line_to(awz_elem* canvas, double x, double y);
awz_status awz_canvas_curve_to(awz_elem* canvas, double x1, double y1, double x2, double y2, double x, double y);
awz_status awz_canvas_close_path(awz_elem* canvas);
awz_status awz_canvas_add_rect(awz_elem* canvas, double x, double y, double width, double height, double radius);
awz_status awz_canvas_add_ellipse(awz_elem* canvas, double cx, double cy, double rx, double ry);
awz_status awz_canvas_paint(awz_elem* canvas, const awz_paint* paint);
awz_status awz_column_add_chart(awz_elem* column, const char* kind, double height, const awz_chart_options* options, awz_elem** out_chart);
awz_status awz_chart_add_category(awz_elem* chart, const char* label);
awz_status awz_chart_add_series(awz_elem* chart, const char* name, const double* values, size_t count, const char* color);
awz_status awz_column_add_toc(awz_elem* column, const awz_toc_options* options);
awz_status awz_text_shaper_set(awz_text_shaper shaper);
awz_text_shaper awz_text_shaper_get(void);
int32_t awz_text_shaper_available(awz_text_shaper shaper);

YUI.add('moodle-availability_credit-form', function (Y, NAME) {

/**
 * JavaScript for form editing course credit conditions.
 *
 * @module moodle-availability_credit-form
 */
M.availability_credit = M.availability_credit || {}; // eslint-disable-line camelcase

/**
 * @class M.availability_credit.form
 * @extends M.core_availability.plugin
 */
M.availability_credit.form = Y.Object(M.core_availability.plugin);

/**
 * Profile fields that can hold the credits, as {id, name}; id 0 is the site-wide field.
 *
 * @property fields
 * @type Array
 */
M.availability_credit.form.fields = [];

/**
 * Initialises this plugin.
 *
 * @method initInner
 * @param {Array} fields Profile fields that can hold the credits
 */
M.availability_credit.form.initInner = function(fields) {
    this.fields = fields || [];
};

M.availability_credit.form.getNode = function(json) {
    var html = '<span class="availability-group mb-3"><label>' +
        M.util.get_string('cost', 'availability_credit') +
        ' <input name="cost" type="text" class="form-control d-inline-block w-auto" size="6"/></label></span>';

    var fields = this.fields.slice();
    var current = json.field ? parseInt(json.field, 10) : 0;
    var known = fields.some(function(field) {
        return field.id === current;
    });
    if (current && !known) {
        fields.push({id: current, name: M.util.get_string('fieldmissing', 'availability_credit', current)});
    }
    if (fields.length > 1) {
        html += ' <span class="availability-group mb-3"><label>' +
            M.util.get_string('field', 'availability_credit') +
            ' <select name="field" class="form-select d-inline-block w-auto">';
        fields.forEach(function(field) {
            html += '<option value="' + field.id + '">' + Y.Escape.html(field.name) + '</option>';
        });
        html += '</select></label></span>';
    }

    var node = Y.Node.create('<span>' + html + '</span>');

    // Set initial values based on the value from the JSON data in Moodle
    // database. This will have values undefined if creating a new one.
    if (json.cost) {
        node.one('input[name=cost]').set('value', json.cost);
    }
    if (node.one('select[name=field]')) {
        node.one('select[name=field]').set('value', String(current));
    }

    // Add event handlers (first time only).
    if (!M.availability_credit.form.addedEvents) {
        M.availability_credit.form.addedEvents = true;

        var root = Y.one('.availability-field');
        root.delegate('change', function() {
            // Update the JSON data in the hidden field of the form.
            M.core_availability.form.update();
        }, '.availability_credit input, .availability_credit select');
    }

    return node;
};

M.availability_credit.form.fillValue = function(value, node) {
    // Compatible with the structure used in the __construct and save functions of condition.php.
    value.cost = this.getValue('cost', node);
    var select = node.one('select[name=field]');
    if (select) {
        var field = parseInt(select.get('value'), 10);
        if (field > 0) {
            value.field = field;
        }
    }
};

/**
 * Gets the numeric value of an input field. Supports decimal points (using
 * dot or comma).
 *
 * @method getValue
 * @param {String} field Name of the input field
 * @param {Y.Node} node The condition's node
 * @return {Number|String} Value of field as number or string if not valid
 */
M.availability_credit.form.getValue = function(field, node) {
    // Get field value.
    var value = node.one('input[name=' + field + ']').get('value');

    // If it is not a valid positive number, return the string.
    if (!(/^[0-9]+([.,][0-9]+)?$/.test(value))) {
        return value;
    }

    // Replace comma with dot and parse as floating-point.
    return parseFloat(value.replace(',', '.'));
};

M.availability_credit.form.fillErrors = function(errors, node) {
    var value = {};
    this.fillValue(value, node);

    if (!Number.isInteger(value.cost)) {
        errors.push('availability_credit:error_cost_must_number');
    } else if (value.cost <= 0) {
        errors.push('availability_credit:error_cost');
    }
};


}, '@VERSION@', {"requires": ["base", "node", "event", "escape", "moodle-core_availability-form"]});

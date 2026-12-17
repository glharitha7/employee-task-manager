$(document).ready(function () {

    var timer;

    $(".status-select").change(function () {

        var select = $(this);

        var taskId = select.attr("data-id");
        var status = select.val();
        var previousStatus = select.attr("data-status");

        // Clear previous message
        clearTimeout(timer);
        $("#message").hide();

        select.prop("disabled", true);

        $.ajax({

            url: "update_status.php",
            type: "POST",
            dataType: "json",

            data: {
                id: taskId,
                status: status
            },

            success: function (response) {

                if (response.success) {

                    $("#message").attr("class",
                        "fixed top-5 right-5 z-50 bg-green-100 text-green-700 p-4 rounded-lg shadow-lg");

                    $("#message").text(response.message);

                    select.attr("data-status", status);

                } else {

                    $("#message").attr("class",
                        "fixed top-5 right-5 z-50 bg-red-100 text-red-700 p-4 rounded-lg shadow-lg");

                    $("#message").text(response.message);

                    select.val(previousStatus);
                }

                $("#message").show();
            },

            error: function () {

                $("#message").attr("class",
                    "bg-red-100 text-red-700 p-3 rounded-lg mb-4");

                $("#message").text("Unable to update task status.");

                $("#message").show();

                select.val(previousStatus);
            },

            complete: function () {

                select.prop("disabled", false);

                timer = setTimeout(function () {
                    $("#message").hide();
                }, 1500);
            }

        });

    });

});
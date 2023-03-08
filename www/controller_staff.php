<?php

include("../lib/_configuration.php");

if (isset($_POST['flag_request'])) {

	$flag_request	= holu_escape($_POST['flag_request']);

	if ($flag_request == "modal") {

		$modal 		= holu_escape($_POST['modal']);
		$data_id 	= holu_escape(holu_decode($_POST['data_id']));
		$source 	= holu_escape($_POST['source']);

		switch ($modal) {
			case "add_staff_form":

?>
		<div class="modal-header">
			<h4 class="modal-title" id="add_userTitle"><i class="fa fa-plus"></i> Add Staff</h4>
			<button type="button" class="close" data-dismiss="modal" aria-label="Close">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>

		<div class="modal-body">
			<form class="form-horizontal" role="form" action="controller_staff.php" method="POST">

				<input type="hidden" name="flag_request" id="flag_request" value="operation" />
				<input type="hidden" name="flag_operation" id="flag_operation" value="add_staff" />

				<div class="form-group row">
	              <label class="col-sm-3 col-form-label" for="province">Province</label>
	              <div class="col-sm-6">
	                <select id="province" name="province" class="form-control select2" required>
	                  <option selected hidden value="">Select an option</option>
	                  <?php echo get_province_option("0"); ?>
	                </select>
	              </div>
	            </div>

				<div class="form-group row">
					<label class="col-sm-3 col-form-label" for="first_name">First Name</label>
					<div class="col-sm-6">
						<input type="text" 
							   id="first_name" 
							   name="first_name" 
							   class="form-control"
							   placeholder="First Name" 
							   required />
					</div>
				</div>

				<div class="form-group row">
					<label class="col-sm-3 col-form-label" for="last_name">Last Name</label>
					<div class="col-sm-6">
						<input type="text" 
							   id="last_name" 
							   name="last_name" 
							   class="form-control" 
							   placeholder="Last Name"
							   required />
					</div>
				</div>

				<div class="form-group row">
					<label class="col-sm-3 col-form-label" for="phone">Phone</label>
					<div class="col-sm-6">
						<input type="text" 
								id="phone" 
								name="phone" 
								class="form-control" 
								placeholder="Phone"
								required />
					</div>
				</div>

				<div class="form-group row">
					<label class="col-sm-3 col-form-label" for="email">Email</label>
					<div class="col-sm-6">
						<input type="email" 
								id="email" 
								name="email" 
								class="form-control" 
								placeholder="Email"
								required />
					</div>
				</div>

				<div class="form-group row">
					<label class="col-sm-3 col-form-label" for="customer_id">Staff ID</label>
					<div class="col-sm-6">
						<input type="text" 
								id="customer_id" 
								name="customer_id" 
								class="form-control" 
								placeholder="Staff ID"
							/>
					</div>
				</div>

				<div class="form-group row">
					<label class="col-sm-3 col-form-label" for="submit"></label>
					<div class="col-sm-6">
						<button type="submit" 
								id="submit" 
								name="submit" 
								class="btn success_btn waves-effect waves-light mr-1">
								<i class="fa fa-save"></i> Add
						</button>
        				<button type="reset" 
        						class="btn btn-secondary waves-effect waves-light">
        						<i class="fa fa-eraser"></i> Reset
        				</button>
					</div>
				</div>

			</form>
		</div>
		<?php
		break;

			case "edit_staff_form";
				$user_sq = $db->query("SELECT * FROM `stuff` WHERE deleted='0' AND id='$data_id' LIMIT 1");

				if ($user_sq->rowCount() > 0) {
					$user_row = $user_sq->fetch();

				?>

				<div class="modal-header">
					<h4 class="modal-title"><i class="fas fa-edit"></i> Edit Staff</h4>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<form class="form-horizontal parsley-form" role="form" action="controller_staff.php" method="POST">

						<input type="hidden" name="flag_request" id="flag_request" value="operation" />

						<input type="hidden" name="flag_operation" id="flag_operation" value="edit_staff" />

						<input type="hidden" name="data_id" id="data_id" value="<?php echo holu_encode($data_id); ?>" />

						<div class="form-group row">
			              <label class="col-sm-3 col-form-label" for="province">Province</label>
			              <div class="col-sm-6">
			                <select id="province" name="province" class="form-control" required>
			                  <option value="">Select an option</option>
			                  <?php 
			                  	foreach($holu_provinces as $province)
			                  	{
			                  		?>
			                  			<option value="<?php echo $province ?>" <?php echo $province == $user_row['province'] ? 'selected' : '' ?> ><?php echo $province ?></option>
			                  		<?php
			                  	}
			                  ?>
			                </select>
			              </div>
			            </div>

						<div class="form-group row">
							<label class="col-sm-3 col-form-label" for="first_name">First Name</label>
							<div class="col-sm-6">
								<input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo $user_row['first_name']; ?>" required>
							</div>
						</div>

						<div class="form-group row">
							<label class="col-sm-3 col-form-label" for="last_name">Last Name</label>
							<div class="col-sm-6">
								<input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo $user_row['last_name']; ?>" required>
							</div>
						</div>

						<div class="form-group row">
							<label class="col-sm-3 col-form-label" for="phone">Phone</label>
							<div class="col-sm-6">
								<input type="text" id="phone" name="phone" class="form-control" value="<?php echo $user_row['phone']; ?>" required>
							</div>
						</div>

						<div class="form-group row">
							<label class="col-sm-3 col-form-label" for="email">Email</label>
							<div class="col-sm-6">
								<input type="text" id="email" name="email" class="form-control" value="<?php echo $user_row['email']; ?>" required>
							</div>
						</div>

						<div class="form-group row">
							<label class="col-sm-3 col-form-label" for="customer_id">Staff ID</label>
							<div class="col-sm-6">
								<input type="text" 
										id="customer_id" 
										name="customer_id" 
										class="form-control" 
										placeholder="Staff ID"
										value="<?php echo $user_row['customer_id']; ?>"
									/>
							</div>
						</div>

						<div class="form-group row">
							<label class="col-sm-3 col-form-label" for="submit"></label>
							<div class="col-sm-6">
								<button type="submit" id="submit" name="submit" 
										class="btn success_btn waves-effect waves-light mr-1">
										<i class="fa fa-save"></i> Edit</button>
            					<button type="reset" class="btn btn-secondary waves-effect waves-light">
            							<i class="fa fa-eraser"></i> Reset</button>
							</div>
						</div>

					</form>
				</div>
			<?php
			}
			break;

			case "delete_staff_form":

				?>

				<div class="modal-header">
					<h4 class="modal-title"><i class="fas fa-trash"></i> Delete Staff</h4>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<form class="form-horizontal parsley-form" role="form" action="controller_staff.php" method="POST">

						<input type="hidden" name="flag_request" id="flag_request" value="operation" />

						<input type="hidden" name="flag_operation" id="flag_operation" value="delete_staff" />

						<input type="hidden" name="data_id" id="data_id" value="<?php echo holu_encode($data_id); ?>" />

						<div class="form-group row">
							<label class="col-sm-1 col-form-label" for="submit"></label>
							<div class="col-sm-11">
								<h3>This item will be permanently deleted. Do you continue?</h3>
							</div>
						</div>

						<div class="form-group row">
							<label class="col-sm-1 col-form-label" for="submit"></label>
							<div class="col-sm-10">
								<button type="submit" 
										id="submit" 
										name="submit" 
										class="btn btn-success waves-effect waves-light mr-1">
										<i class="fa fa-check-circle"></i> Yes
								</button>
		           				<button type="reset" 
		           						class="btn btn-secondary waves-effect waves-light" data-dismiss="modal">
		           						<i class="fa fa-times-circle"></i> No
		           				</button>
							</div>
						</div>

					</form>
				</div>


			<script type="text/javascript">
				var data_id = $("#data_id").val();
				var flag_request = $("#flag_request").val();
				var flag_operation = $("#flag_operation").val();
			</script>
			<?php
				break;
				default:
			?>

			<div class="modal-header">
				<h4 class="modal-title">Not Found</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<h3 class="text-center">Sorry! we couldn't find this operation.</h3>
			</div>

			<?php
				break;
				}
			} else if ($flag_request == "operation") {
				$flag_operation = holu_escape($_POST['flag_operation']);

			switch ($flag_operation) {

			case "add_staff":

				$first_name = holu_escape($_POST['first_name']);
				$last_name = holu_escape($_POST['last_name']);
				$phone = holu_escape($_POST['phone']);
				$email = holu_escape($_POST['email']);
				$customer_id = holu_escape($_POST['customer_id']);
				$province = holu_escape($_POST['province']);

				if (!empty($first_name) and !empty($last_name) and !empty($phone) and !empty($email)) {

					$stuff_sq = $db->prepare("SELECT * FROM `stuff` WHERE email=:email AND deleted='0'");
					$stuff_sqx = $stuff_sq->execute([
						'email' => $email
					]);

					if ($stuff_sq->rowCount() == 0) {

						$statement = $db->prepare('INSERT INTO `stuff` (insertion_date, insertion_time,deleted, first_name, last_name, phone, email, customer_id, province)
						    									VALUES (:insertion_date, :insertion_time, :deleted, :first_name, :last_name, :phone, :email, :customer_id, :province)');
						$result = $statement->execute([
						    'insertion_date' => $holu_date,
						    'insertion_time' => $holu_time,
						    'deleted'		 => '0',
						    'first_name' 	 => $first_name,
						    'last_name' 	 => $last_name,
						    'phone' 	     => $phone,
						    'email' 	     => $email,
						    'customer_id' 	 => $customer_id,
						    'province' 	     => $province,
						]);

					}
				}

				if ($result) {
					header("location:list_staff.php?success");
					exit();
				} else {
					header("location:list_staff.php?error");
					exit();
				}

				break;

			case "edit_staff":

				$data_id = holu_escape(holu_decode($_POST['data_id']));
				$first_name = holu_escape($_POST['first_name']);
				$last_name = holu_escape($_POST['last_name']);
				$phone = holu_escape($_POST['phone']);
				$email = holu_escape($_POST['email']);
				$customer_id = holu_escape($_POST['customer_id']);
				$province = holu_escape($_POST['province']);

				if (!empty($first_name) and !empty($last_name) and !empty($phone) and !empty($email)) {

					$user_uq = $db->prepare( 
						"UPDATE `stuff` SET 
							first_name=:first_name, 
							last_name=:last_name, 
							phone=:phone,
							email=:email,
							customer_id=:customer_id,	
							province=:province
						WHERE id=:data_id LIMIT 1"
					);

					$user_uqx = $user_uq->execute([
						'first_name' => $first_name,
						'last_name'  => $last_name,
						'phone'      => $phone,
						'email'      => $email,
						'customer_id' => $customer_id,
						'province'   => $province,
						'data_id'    => $data_id
					]);

				}

				if ($user_uqx) {
					header("location:list_staff.php?success");
					exit();
				} else {
					header("location:list_staff.php?error");
					exit();
				}

				break;

			case "delete_staff":

				$data_id = holu_escape(holu_decode($_POST['data_id']));

				$user_dq = $db->prepare("UPDATE `stuff` SET deleted='1' WHERE id=:data_id LIMIT 1");
				$user_dqx = $user_dq->execute([
					'data_id' => $data_id
				]);

				if ($user_dqx) {
					header("location:list_staff.php?success");
					exit();
				} else {
					header("location:list_staff.php?error");
					exit();
				}

				break;

			case "set_accessibilty":

				var_dump($holu_time);

				$data_id = holu_escape(holu_decode($_POST['data_id']));
				$access_path = holu_escape($_POST['access_path']);
				
				$accessibility_uq = $db->prepare("UPDATE `accessibilities` SET is_accessed='0' WHERE system_users_id=:data_id AND access_point LIKE :access_path");

				$accessibility_sqx = $accessibility_uq->execute([
					'data_id' => $data_id,
					'access_path' => $access_path . '%'
				]);

				$flag = 1;
				if (isset($_POST['access_points'])) {
					$access_points = $_POST['access_points'];

					foreach ($access_points as $access_point) {
						$access_point = holu_escape($access_point);
						var_dump($access_point);
						$accessibility_sq = $db->prepare("SELECT id FROM `accessibilities` WHERE access_point=:access_point AND system_users_id=:data_id LIMIT 1");

						$accessibility_sqx = $accessibility_sq->execute([
							'access_point' => $access_point,
							'data_id' => $data_id
						]);

						if ($accessibility_sq->rowCount() > 0) {
							$accessibility_uq2 = $db->prepare("UPDATE `accessibilities` SET is_accessed='1' WHERE access_point=:access_point AND system_users_id=:data_id LIMIT 1");
							$accessibility_uqx2 = $accessibility_uq2->execute([
								'access_point' => $access_point,
								'data_id' => $data_id
							]);

							if (!$accessibility_uqx2) {
								$flag++;
							}
						} else {
							$accessibility_iq = $db->prepare("INSERT INTO `accessibilities` (access_point, is_accessed, system_users_id, insertion_date, insertion_time, users_id) VALUES (:access_point, '1', :data_id, :holu_date, :holu_time, :holu_users_id)");

							$accessibility_iqx = $accessibility_iq->execute([
								'access_point' => $access_point,
								'data_id' => $data_id,
								'holu_date' => $holu_date,
								'holu_time' => $holu_time,
								'holu_users_id' => $holu_users_id
							]);

							if (!$accessibility_iqx) {
								$flag++;
							}
						}
					}
				}

				$accessibility_uq3 = $db->prepare("UPDATE `accessibilities` SET is_accessed='1' WHERE system_users_id=:data_id AND access_point='system_accessibility/home/default/' LIMIT 1");
				$accessibility_uqx3 = $accessibility_uq3->execute([
					'data_id' => $data_id
				]);

				if ($flag == 1) {
					echo "1";
					exit();
				} else {
					echo "0";
					exit();
				}

				break;

			default: {
				}
			break;
		}
	}
}
?>
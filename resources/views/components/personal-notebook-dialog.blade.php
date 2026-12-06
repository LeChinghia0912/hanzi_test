<dialog id="personal-notebook-dialog" class="app-dialog" aria-labelledby="notebook-dialog-title" aria-describedby="notebook-dialog-message">
  <form>
    <h2 id="notebook-dialog-title"></h2>
    <p id="notebook-dialog-message"></p>
    <label class="notebook-dialog-field" id="notebook-destination-field">
      <span>Sổ tay đích</span>
      <select class="search-input" name="destination"></select>
    </label>
    <div id="notebook-details-fields">
      <label class="notebook-dialog-field">
        <span>Tên sổ tay</span>
        <input type="text" class="search-input" name="name" maxlength="80" placeholder="Ví dụ: Từ vựng đi du lịch">
      </label>
      <label class="notebook-dialog-field">
        <span>Mô tả (không bắt buộc)</span>
        <input type="text" class="search-input" name="description" maxlength="255">
      </label>
    </div>
    <p id="notebook-dialog-error" role="alert" hidden></p>
    <div class="app-dialog-actions">
      <button type="button" class="app-dialog-button" data-cancel>Hủy</button>
      <button type="submit" class="app-dialog-button app-dialog-accept"></button>
    </div>
  </form>
</dialog>
